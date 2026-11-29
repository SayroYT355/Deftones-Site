<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
session_name('deftones_clase5');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/clase5/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function readScalarInput(int $source, string $key): ?string
{
    $value = filter_input($source, $key, FILTER_UNSAFE_RAW, FILTER_REQUIRE_SCALAR);

    if ($value === null) {
        return null;
    }

    if ($value === false) {
        return '';
    }

    return trim($value);
}

function textLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function saveOpinion(array $opinion): void
{
    $dataDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'data';
    if (!is_dir($dataDirectory) && !mkdir($dataDirectory, 0750, true) && !is_dir($dataDirectory)) {
        throw new RuntimeException('No se pudo crear el directorio de opiniones.');
    }

    $file = fopen($dataDirectory . DIRECTORY_SEPARATOR . 'opinions.json', 'c+b');
    if ($file === false) {
        throw new RuntimeException('No se pudo abrir el archivo de opiniones.');
    }

    try {
        if (!flock($file, LOCK_EX)) {
            throw new RuntimeException('No se pudo bloquear el archivo de opiniones.');
        }

        rewind($file);
        $contents = stream_get_contents($file);
        if ($contents === false) {
            throw new RuntimeException('No se pudo leer el archivo de opiniones.');
        }

        $opinions = $contents === '' ? [] : json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($opinions) || !array_is_list($opinions)) {
            throw new RuntimeException('El archivo de opiniones tiene un formato inesperado.');
        }

        $opinions[] = $opinion;
        $encoded = json_encode($opinions, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $payload = $encoded . PHP_EOL;
        rewind($file);
        if (!ftruncate($file, 0)) {
            throw new RuntimeException('No se pudo guardar la opinión.');
        }

        $offset = 0;
        while ($offset < strlen($payload)) {
            $written = fwrite($file, substr($payload, $offset));
            if ($written === false || $written === 0) {
                throw new RuntimeException('No se pudo guardar la opinión.');
            }
            $offset += $written;
        }

        if (!fflush($file)) {
            throw new RuntimeException('No se pudo guardar la opinión.');
        }
    } finally {
        if (is_resource($file)) {
            flock($file, LOCK_UN);
            fclose($file);
        }
    }
}

$albums = [
    ['title' => 'Adrenaline', 'year' => 1995, 'description' => 'El debut crudo y energético de la banda.'],
    ['title' => 'Around the Fur', 'year' => 1997, 'description' => 'Riffs potentes y contrastes entre intensidad y atmósfera.'],
    ['title' => 'White Pony', 'year' => 2000, 'description' => 'Un álbum que amplía el sonido con texturas y capas electrónicas.'],
    ['title' => 'Deftones', 'year' => 2003, 'description' => 'Un recorrido de gran intensidad y variedad dinámica.'],
    ['title' => 'Saturday Night Wrist', 'year' => 2006, 'description' => 'Paisajes sonoros, contrastes y momentos experimentales.'],
    ['title' => 'Diamond Eyes', 'year' => 2010, 'description' => 'Un álbum de guitarras expansivas y bases rítmicas firmes.'],
    ['title' => 'Koi No Yokan', 'year' => 2012, 'description' => 'Capas envolventes y canciones de crecimiento gradual.'],
    ['title' => 'Gore', 'year' => 2016, 'description' => 'Texturas y armonías que exploran otra faceta de la banda.'],
    ['title' => 'Ohms', 'year' => 2020, 'description' => 'Una producción densa que combina peso y melodía.'],
    ['title' => 'Private Music', 'year' => 2025, 'description' => 'Una etapa reciente en la discografía de Deftones.'],
];

if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$search = readScalarInput(INPUT_GET, 'q') ?? '';
$searchError = '';
if (textLength($search) > 80) {
    $searchError = 'La búsqueda no puede superar los 80 caracteres.';
    $search = '';
}

$searchResults = [];
if ($search !== '' && $searchError === '') {
    foreach ($albums as $album) {
        if (
            stripos($album['title'], $search) !== false
            || stripos((string) $album['year'], $search) !== false
            || stripos($album['description'], $search) !== false
        ) {
            $searchResults[] = $album;
        }
    }
}

$formValues = ['name' => '', 'email' => '', 'opinion' => ''];
$errors = [];
$successMessage = '';
$flashMessage = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);
if ($flashMessage === 'opinion_saved') {
    $successMessage = 'Gracias: tu opinión se guardó correctamente.';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    foreach (array_keys($formValues) as $field) {
        $formValues[$field] = readScalarInput(INPUT_POST, $field) ?? '';
    }

    $submittedToken = readScalarInput(INPUT_POST, 'csrf_token') ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $errors['form'] = 'El formulario venció o no es válido. Actualizá la página e intentá de nuevo.';
    }

    if ($formValues['name'] === '') {
        $errors['name'] = 'Ingresá tu nombre.';
    } elseif (textLength($formValues['name']) > 80) {
        $errors['name'] = 'El nombre no puede superar los 80 caracteres.';
    }

    if ($formValues['email'] === '') {
        $errors['email'] = 'Ingresá tu correo electrónico.';
    } elseif (filter_var($formValues['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Ingresá un correo electrónico válido.';
    } elseif (textLength($formValues['email']) > 254) {
        $errors['email'] = 'El correo no puede superar los 254 caracteres.';
    }

    if ($formValues['opinion'] === '') {
        $errors['opinion'] = 'Escribí tu opinión.';
    } elseif (textLength($formValues['opinion']) < 5 || textLength($formValues['opinion']) > 1000) {
        $errors['opinion'] = 'La opinión debe tener entre 5 y 1000 caracteres.';
    }

    if ($errors === []) {
        try {
            saveOpinion([
                'name' => $formValues['name'],
                'opinion' => $formValues['opinion'],
                'created_at' => gmdate('c'),
            ]);
            $_SESSION['flash_success'] = 'opinion_saved';
            header('Location: index.php', true, 303);
            exit;
        } catch (JsonException | RuntimeException $exception) {
            error_log('Clase 5: ' . $exception->getMessage());
            $errors['form'] = 'No se pudo guardar la opinión. Probá de nuevo más tarde.';
        }
    }
}

$savedOpinions = [];
$opinionsFile = __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'opinions.json';
if (is_file($opinionsFile)) {
    $contents = file_get_contents($opinionsFile);
    if ($contents === false) {
        error_log('Clase 5: no se pudo leer el archivo de opiniones.');
        $errors['storage'] = 'No se pudieron cargar las opiniones guardadas.';
    } else {
        try {
            $decodedOpinions = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($decodedOpinions) || !array_is_list($decodedOpinions)) {
                throw new JsonException('El formato de opiniones no es válido.');
            }
            $savedOpinions = array_slice(array_reverse($decodedOpinions), 0, 5);
        } catch (JsonException $exception) {
            error_log('Clase 5: ' . $exception->getMessage());
            $errors['storage'] = 'No se pudieron cargar las opiniones guardadas.';
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Ejemplo de formularios PHP GET y POST con validación de servidor y salida segura.">
    <title>Clase 5: formularios GET y POST | Deftones Fan Site</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="site-header">
        <p class="eyebrow">Deftones Fan Site · Trabajo práctico</p>
        <h1>Clase 5: formularios seguros</h1>
        <p>Un ejemplo práctico de solicitudes GET y POST, validación en PHP y protección contra XSS.</p>
    </header>

    <main>
        <section class="panel" aria-labelledby="search-title">
            <div class="section-heading">
                <span class="step">01 · GET</span>
                <h2 id="search-title">Buscá en la discografía</h2>
                <p>La consulta se transmite en la URL y sirve para búsquedas y filtros.</p>
            </div>
            <form method="get" action="index.php" class="form-grid">
                <label for="q">Álbum, año o descripción</label>
                <div class="input-row">
                    <input id="q" name="q" type="search" maxlength="80" value="<?= escapeHtml($search) ?>" placeholder="Por ejemplo: White Pony" autocomplete="off">
                    <button type="submit">Buscar</button>
                </div>
            </form>

            <?php if ($searchError !== ''): ?>
                <p class="message error" role="alert"><?= escapeHtml($searchError) ?></p>
            <?php elseif ($search !== ''): ?>
                <div class="results" aria-live="polite">
                    <h3>Resultados para “<?= escapeHtml($search) ?>”</h3>
                    <?php if ($searchResults === []): ?>
                        <p>No encontramos coincidencias. Probá con otro álbum o año.</p>
                    <?php else: ?>
                        <ul class="album-list">
                            <?php foreach ($searchResults as $album): ?>
                                <li>
                                    <strong><?= escapeHtml($album['title']) ?></strong>
                                    <span><?= escapeHtml((string) $album['year']) ?></span>
                                    <p><?= escapeHtml($album['description']) ?></p>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel" aria-labelledby="opinion-title">
            <div class="section-heading">
                <span class="step">02 · POST</span>
                <h2 id="opinion-title">Dejá tu opinión</h2>
                <p>Los datos se validan en el servidor. El correo se comprueba, pero no se guarda.</p>
            </div>

            <?php if ($successMessage !== ''): ?>
                <p class="message success" role="status"><?= escapeHtml($successMessage) ?></p>
            <?php endif; ?>

            <?php if (isset($errors['form'])): ?>
                <p class="message error" role="alert"><?= escapeHtml($errors['form']) ?></p>
            <?php endif; ?>

            <?php if (isset($errors['storage'])): ?>
                <p class="message error" role="alert"><?= escapeHtml($errors['storage']) ?></p>
            <?php endif; ?>

            <form method="post" action="index.php" class="form-grid" novalidate>
                <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['csrf_token']) ?>">

                <label for="name">Nombre</label>
                <input id="name" name="name" type="text" maxlength="80" autocomplete="name" required<?= isset($errors['name']) ? ' aria-describedby="name-error"' : '' ?> value="<?= escapeHtml($formValues['name']) ?>">
                <?php if (isset($errors['name'])): ?>
                    <span class="field-error" id="name-error"><?= escapeHtml($errors['name']) ?></span>
                <?php endif; ?>

                <label for="email">Correo electrónico</label>
                <input id="email" name="email" type="email" maxlength="254" autocomplete="email" required<?= isset($errors['email']) ? ' aria-describedby="email-error"' : '' ?> value="<?= escapeHtml($formValues['email']) ?>">
                <?php if (isset($errors['email'])): ?>
                    <span class="field-error" id="email-error"><?= escapeHtml($errors['email']) ?></span>
                <?php endif; ?>

                <label for="opinion">Opinión sobre el sitio</label>
                <textarea id="opinion" name="opinion" rows="5" minlength="5" maxlength="1000" required<?= isset($errors['opinion']) ? ' aria-describedby="opinion-error"' : '' ?>><?= escapeHtml($formValues['opinion']) ?></textarea>
                <?php if (isset($errors['opinion'])): ?>
                    <span class="field-error" id="opinion-error"><?= escapeHtml($errors['opinion']) ?></span>
                <?php endif; ?>

                <button type="submit">Enviar opinión</button>
                <p class="privacy-note">La opinión y el nombre quedan en el almacenamiento local del servidor. El correo no se conserva.</p>
            </form>

            <?php if ($savedOpinions !== []): ?>
                <div class="results">
                    <h3>Opiniones recientes</h3>
                    <ul class="opinion-list">
                        <?php foreach ($savedOpinions as $savedOpinion): ?>
                            <?php if (is_array($savedOpinion) && isset($savedOpinion['name'], $savedOpinion['opinion'])): ?>
                                <li>
                                    <strong><?= escapeHtml((string) $savedOpinion['name']) ?></strong>
                                    <p><?= nl2br(escapeHtml((string) $savedOpinion['opinion'])) ?></p>
                                </li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer>
        <p>Clase 5 · Procesamiento de datos con PHP</p>
        <a href="../html/index.php">Volver al sitio principal</a>
    </footer>
</body>
</html>
