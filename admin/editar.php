<?php
require_once __DIR__ . '/_bootstrap.php';

$rawId = $_GET['id'] ?? '';
$postId = is_string($rawId) ? tp7PositiveId($rawId) : null;
if ($postId === null) {
    http_response_code(400);
    exit('El identificador de la publicación no es válido.');
}

$select = $pdo->prepare(
    'SELECT id, author_id, category_id, status_id, title, content
     FROM posts
     WHERE id = :id'
);
$select->execute([':id' => $postId]);
$post = $select->fetch();
if ($post === false) {
    http_response_code(404);
    exit('No se encontró la publicación solicitada.');
}

$options = tp7FormOptions($pdo);
$values = [
    'title' => $post['title'],
    'content' => $post['content'],
    'category_id' => (string)$post['category_id'],
    'status_id' => (string)$post['status_id'],
    'author_id' => (string)$post['author_id'],
];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    tp7RequirePost();
    foreach (array_keys($values) as $field) {
        $values[$field] = tp7PostString($field);
    }

    $errors = tp7ValidatePost($values, $options);
    if ($errors === []) {
        $slug = tp7UniqueSlug($pdo, $values['title'], $postId);
        try {
            $update = $pdo->prepare(
                'UPDATE posts
                 SET author_id = :author_id,
                     category_id = :category_id,
                     status_id = :status_id,
                     title = :title,
                     slug = :slug,
                     content = :content
                 WHERE id = :id'
            );
            $update->execute([
                ':author_id' => $values['author_id'],
                ':category_id' => $values['category_id'],
                ':status_id' => $values['status_id'],
                ':title' => $values['title'],
                ':slug' => $slug,
                ':content' => $values['content'],
                ':id' => $postId,
            ]);
        } catch (PDOException $error) {
            error_log('CRUD TP7 al actualizar una publicación: ' . $error->getMessage());
            $errors[] = 'No se pudo actualizar la publicación. Revisá los datos y volvé a intentar.';
        }

        if ($errors === []) {
            tp7Redirect('updated');
        }
    }
}

$titulo_pagina = 'Editar publicación | Deftones';
$descripcion_pagina = 'Formulario local para actualizar una publicación del Blog.';
$pagina_actual = 'blog';
$ruta_navegacion = '../html/';
$omitir_canonical = true;
$clase_body = 'tp7-admin-page';
$submitLabel = 'Guardar cambios';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="tp7-admin">
    <div class="tp7-admin-heading">
        <div>
            <p class="tp7-eyebrow">MÓDULO LOCAL · TP7 · UPDATE</p>
            <h2>Editar publicación</h2>
            <p>Modificá el contenido y guardá los cambios en MySQL.</p>
        </div>
    </div>

    <section class="article-container tp7-admin-card" aria-labelledby="edit-heading">
        <h3 id="edit-heading">Datos de la publicación</h3>
        <?php if ($options['categories'] === [] || $options['statuses'] === [] || $options['users'] === []): ?>
            <p class="tp7-message tp7-message-error" role="alert">Faltan datos maestros para editar. Verificá la importación de `tp6/consultas.sql`.</p>
        <?php else: ?>
            <?php require __DIR__ . '/_post-form.php'; ?>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
