<?php
require_once __DIR__ . '/_bootstrap.php';

$query = $pdo->prepare(
    'SELECT p.id, p.title, p.created_at, p.updated_at,
            u.full_name AS author_name, c.name AS category_name, s.name AS status_name
     FROM posts AS p
     INNER JOIN users AS u ON u.id = p.author_id
     INNER JOIN categories AS c ON c.id = p.category_id
     INNER JOIN post_statuses AS s ON s.id = p.status_id
     ORDER BY p.created_at DESC, p.id DESC'
);
$query->execute();
$posts = $query->fetchAll();

$messages = [
    'created' => 'La publicación se creó correctamente.',
    'updated' => 'La publicación se actualizó correctamente.',
    'deleted' => 'La publicación se eliminó correctamente.',
    'missing' => 'La publicación ya no existía o fue eliminada previamente.',
];
$requestedStatus = $_GET['status'] ?? '';
$message = is_string($requestedStatus) ? ($messages[$requestedStatus] ?? '') : '';

$titulo_pagina = 'Administrar publicaciones | Deftones';
$descripcion_pagina = 'Panel local para crear, consultar, actualizar y eliminar publicaciones del Blog.';
$pagina_actual = 'blog';
$ruta_navegacion = '../html/';
$omitir_canonical = true;
$clase_body = 'tp7-admin-page';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="tp7-admin">
    <div class="tp7-admin-heading">
        <div>
            <p class="tp7-eyebrow">MÓDULO LOCAL · TP7 · PDO + MYSQL</p>
            <h2>Administración del Blog</h2>
            <p>Gestioná las publicaciones del esquema normalizado de `deftones_blog_tp6`.</p>
        </div>
        <a class="btn" href="crear.php">Nueva publicación</a>
    </div>

    <section class="article-container tp7-admin-card" aria-labelledby="posts-heading">
        <h3 id="posts-heading">Publicaciones</h3>
        <?php if ($message !== ''): ?>
            <p class="tp7-message" role="status"><?= tp7Escape($message) ?></p>
        <?php endif; ?>

        <?php if ($posts === []): ?>
            <p>Todavía no hay publicaciones. Importá primero `tp6/consultas.sql` o creá una nueva.</p>
        <?php else: ?>
            <div class="tp7-table-wrap">
                <table class="tp7-table">
                    <thead>
                        <tr>
                            <th scope="col">Título</th>
                            <th scope="col">Autor</th>
                            <th scope="col">Categoría</th>
                            <th scope="col">Estado</th>
                            <th scope="col">Actualizada</th>
                            <th scope="col">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $post): ?>
                            <?php $postId = (int)$post['id']; ?>
                            <tr>
                                <td><?= tp7Escape($post['title']) ?></td>
                                <td><?= tp7Escape($post['author_name']) ?></td>
                                <td><?= tp7Escape($post['category_name']) ?></td>
                                <td><?= tp7Escape($post['status_name']) ?></td>
                                <td><?= tp7Escape($post['updated_at']) ?></td>
                                <td>
                                    <div class="tp7-actions">
                                        <a class="btn" href="editar.php?id=<?= $postId ?>">Editar</a>
                                        <form class="tp7-inline-form" action="eliminar.php" method="post" onsubmit="return confirm('¿Eliminar esta publicación y sus comentarios asociados?');">
                                            <input type="hidden" name="csrf_token" value="<?= tp7Escape(currentCsrfToken()) ?>">
                                            <input type="hidden" name="id" value="<?= $postId ?>">
                                            <button class="btn tp7-delete-button" type="submit">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <p class="tp7-local-note">Este módulo es para la demostración local del TP7 y solo acepta conexiones desde esta computadora.</p>
    <a class="btn btn-secondary" href="../html/blog.php">Volver al Blog</a>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
