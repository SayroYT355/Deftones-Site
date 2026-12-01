<?php
require_once __DIR__ . '/_bootstrap.php';

$errorMessage = '';
$errorCode = $_GET['error'] ?? '';
$registered = $_GET['registrado'] ?? '';
$closed = $_GET['cerrado'] ?? '';
if ($errorCode === 'acceso_denegado') {
    $errorMessage = 'Iniciá sesión para acceder a esa sección.';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    tp8RequirePost();
    $email = strtolower(tp8TextInput('email'));
    $password = tp8Input('password');

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || $password === '') {
        $errorMessage = 'El correo o la contraseña no son correctos.';
    } else {
        try {
            $query = $pdo->prepare(
                'SELECT id, full_name, password_hash
                 FROM users
                 WHERE email = :email
                 LIMIT 1'
            );
            $query->execute([':email' => $email]);
            $user = $query->fetch();

            if ($user === false || !password_verify($password, $user['password_hash'])) {
                $errorMessage = 'El correo o la contraseña no son correctos.';
            } else {
                $role = tp8RoleForUser($pdo, (int)$user['id']);
                if ($role === null) {
                    $errorMessage = 'La cuenta no tiene un rol habilitado. Contactá al administrador del sitio.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['usuario_id'] = (int)$user['id'];
                    $_SESSION['usuario_nombre'] = $user['full_name'];
                    $_SESSION['rol'] = $role;
                    rotateCsrfToken();
                    header('Location: /auth/dashboard.php', true, 303);
                    exit;
                }
            }
        } catch (PDOException $error) {
            error_log('TP8 al iniciar sesión: ' . $error->getMessage());
            $errorMessage = 'No se pudo validar el acceso. Revisá la conexión y volvé a intentar.';
        }
    }
}

$titulo_pagina = 'Iniciar sesión | Deftones';
$descripcion_pagina = 'Iniciá sesión para acceder a las secciones protegidas del sitio.';
$pagina_actual = 'auth';
$ruta_navegacion = '../html/';
$omitir_canonical = true;
$clase_body = 'tp8-auth-page';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="tp8-auth">
    <section class="article-container tp8-auth-card" aria-labelledby="login-title">
        <p class="tp7-eyebrow">TP8 · ACCESO</p>
        <h2 id="login-title">Iniciar sesión</h2>

        <?php if ($registered === '1'): ?>
            <p class="tp7-message" role="status">Cuenta creada. Ahora podés iniciar sesión.</p>
        <?php endif; ?>
        <?php if ($closed === '1'): ?>
            <p class="tp7-message" role="status">Sesión cerrada correctamente.</p>
        <?php endif; ?>
        <?php if ($errorMessage !== ''): ?>
            <p class="tp7-message tp7-message-error" role="alert"><?= tp8Escape($errorMessage) ?></p>
        <?php endif; ?>

        <form class="blog-form tp8-auth-form" method="post" autocomplete="on">
            <input type="hidden" name="csrf_token" value="<?= tp8Escape(currentCsrfToken()) ?>">
            <label for="login-email">Correo electrónico
                <input id="login-email" name="email" type="email" maxlength="254" autocomplete="email" required>
            </label>
            <label for="login-password">Contraseña
                <input id="login-password" name="password" type="password" autocomplete="current-password" required>
            </label>
            <button class="btn" type="submit">Ingresar</button>
        </form>

        <p class="tp8-auth-links">¿Todavía no tenés cuenta? <a href="registro.php">Registrate</a>.</p>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
