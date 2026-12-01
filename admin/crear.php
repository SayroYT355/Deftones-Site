<?php
require_once __DIR__ . '/_bootstrap.php';

$options = tp7FormOptions($pdo);
$values = [
    'title' => '',
    'content' => '',
    'category_id' => '',
    'status_id' => '',
    'author_id' => '',
];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    tp7RequirePost();
    foreach (array_keys($values) as $field) {
        $values[$field] = tp7PostString($field);
    }

    $errors = tp7ValidatePost($values, $options);
    if ($errors === []) {
        $slug = tp7UniqueSlug($pdo, $values['title']);
        try {
            $query = $pdo->prepare(
                'INSERT INTO posts (author_id, category_id, status_id, title, slug, content)
                 VALUES (:author_id, :category_id, :status_id, :title, :slug, :content)'
            );
            $query->execute([
                ':author_id' => $values['author_id'],
                ':category_id' => $values['category_id'],
                ':status_id' => $values['status_id'],
                ':title' => $values['title'],
                ':slug' => $slug,
                ':content' => $values['content'],
            ]);
        } catch (PDOException $error) {
            error_log('CRUD TP7 al crear una publicación: ' . $error->getMessage());
            $errors[] = 'No se pudo guardar la publicación. Revisá los datos y volvé a intentar.';
        }

        if ($errors === []) {
            tp7Redirect('created');
        }
    }
}

$titulo_pagina = 'Nueva publicación | Deftones';
$descripcion_pagina = 'Formulario local para crear una publicación del Blog.';
$pagina_actual = 'blog';
$ruta_navegacion = '../html/';
$omitir_canonical = true;
$clase_body = 'tp7-admin-page';
$submitLabel = 'Crear publicación';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="tp7-admin">
    <div class="tp7-admin-heading">
        <div>
            <p class="tp7-eyebrow">MÓDULO LOCAL · TP7 · CREATE</p>
            <h2>Nueva publicación</h2>
            <p>Completá los datos para guardar una entrada en MySQL.</p>
        </div>
    </div>

    <section class="article-container tp7-admin-card" aria-labelledby="create-heading">
        <h3 id="create-heading">Datos de la publicación</h3>
        <?php if ($options['categories'] === [] || $options['statuses'] === [] || $options['users'] === []): ?>
            <p class="tp7-message tp7-message-error" role="alert">Faltan datos maestros. Importá `tp6/consultas.sql` para cargar autores, categorías y estados de prueba.</p>
        <?php else: ?>
            <?php require __DIR__ . '/_post-form.php'; ?>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
