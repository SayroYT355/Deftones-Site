<?php
require_once __DIR__ . '/_bootstrap.php';
tp7RequirePost();

$postId = tp7PositiveId(tp7PostString('id'));
if ($postId === null) {
    http_response_code(400);
    exit('El identificador de la publicación no es válido.');
}

try {
    $query = $pdo->prepare('DELETE FROM posts WHERE id = :id');
    $query->execute([':id' => $postId]);
} catch (PDOException $error) {
    error_log('CRUD TP7 al eliminar una publicación: ' . $error->getMessage());
    http_response_code(500);
    exit('No se pudo eliminar la publicación. Revisá la conexión y los permisos de MySQL.');
}

tp7Redirect($query->rowCount() === 1 ? 'deleted' : 'missing');
