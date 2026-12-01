<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';

function importRows(string $filename, string $key): array {
    $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . $filename;
    if (!is_file($path)) return [];

    try {
        $data = json_decode((string)file_get_contents($path), true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new RuntimeException('No se pudo interpretar un archivo JSON del Blog.', 0, $error);
    }

    if (!is_array($data) || !is_array($data[$key] ?? null)) {
        throw new RuntimeException('La estructura de un archivo JSON del Blog no es válida.');
    }

    return $data[$key];
}

function requiredString(array $row, string $key): string {
    $value = $row[$key] ?? null;
    if (!is_string($value) || $value === '' || preg_match('//u', $value) !== 1) {
        throw new RuntimeException('Un registro JSON tiene un campo de texto inválido.');
    }
    return $value;
}

function importDate(array $row): string {
    $value = requiredString($row, 'createdAt');
    try {
        return (new DateTimeImmutable($value))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    } catch (Throwable $error) {
        throw new RuntimeException('Un registro JSON tiene una fecha inválida.', 0, $error);
    }
}

function importedPasswordHash(array $row): string {
    $hash = requiredString($row, 'passwordHash');
    if (str_starts_with($hash, '$')) return $hash;

    $salt = $row['salt'] ?? null;
    if (preg_match('/^[a-f0-9]{128}$/i', $hash) && is_string($salt) && preg_match('/^[a-f0-9]{32}$/i', $salt)) {
        return 'legacy-scrypt:' . $salt . ':' . $hash;
    }

    throw new RuntimeException('Una cuenta tiene un formato de hash que no se puede importar con seguridad.');
}

function assertEmptyTables(mysqli $database): void {
    foreach (['users', 'posts', 'comments'] as $table) {
        $result = $database->query("SELECT COUNT(*) AS row_count FROM `$table`");
        $count = (int)$result->fetch_assoc()['row_count'];
        $result->free();
        if ($count !== 0) {
            throw new RuntimeException('La importación se cancela porque las tablas destino no están vacías. No se modificó ningún dato.');
        }
    }
}

try {
    $users = importRows('local-store.json', 'users');
    $comments = importRows('comments.json', 'comments');
    $posts = importRows('posts.json', 'posts');
    $database = databaseConnection();
    assertEmptyTables($database);

    $userIds = [];
    foreach ($users as $user) {
        if (!is_array($user)) throw new RuntimeException('El archivo de cuentas contiene un registro inválido.');
        $oldId = requiredString($user, 'id');
        $username = requiredString($user, 'username');
        if (mb_strlen($username, 'UTF-8') > 24) throw new RuntimeException('Un nombre de usuario supera el límite de la tabla MySQL.');
        $userIds[$oldId] = bin2hex(random_bytes(16));
        importedPasswordHash($user);
        importDate($user);
    }
    if (count($userIds) !== count($users)) throw new RuntimeException('Hay identificadores de usuario duplicados en los JSON.');

    foreach ($comments as $comment) {
        if (!is_array($comment)) throw new RuntimeException('El archivo de comentarios contiene un registro inválido.');
        $oldUserId = requiredString($comment, 'userId');
        if (!isset($userIds[$oldUserId])) throw new RuntimeException('Hay un comentario cuyo usuario no se encuentra en el JSON de cuentas.');
        $text = requiredString($comment, 'text');
        if (mb_strlen($text, 'UTF-8') > 1000) throw new RuntimeException('Un comentario supera el límite de la tabla MySQL.');
        importDate($comment);
    }

    foreach ($posts as $post) {
        if (!is_array($post)) throw new RuntimeException('El archivo de publicaciones contiene un registro inválido.');
        $oldUserId = requiredString($post, 'userId');
        if (!isset($userIds[$oldUserId])) throw new RuntimeException('Hay una publicación cuyo usuario no se encuentra en el JSON de cuentas.');
        $title = requiredString($post, 'title');
        $text = requiredString($post, 'text');
        if (mb_strlen($title, 'UTF-8') > 120 || mb_strlen($text, 'UTF-8') > 65535) {
            throw new RuntimeException('Una publicación supera el límite de la tabla MySQL.');
        }
        importDate($post);
    }

    $database->begin_transaction();
    try {
        $insertUser = $database->prepare('INSERT INTO users (id, username, password_hash, created_at) VALUES (?, ?, ?, ?)');
        foreach ($users as $user) {
            $id = $userIds[$user['id']];
            $username = $user['username'];
            $passwordHash = importedPasswordHash($user);
            $createdAt = importDate($user);
            $insertUser->bind_param('ssss', $id, $username, $passwordHash, $createdAt);
            $insertUser->execute();
        }
        $insertUser->close();

        $insertComment = $database->prepare('INSERT INTO comments (id, user_id, content, created_at) VALUES (?, ?, ?, ?)');
        foreach ($comments as $comment) {
            $id = bin2hex(random_bytes(16));
            $userId = $userIds[$comment['userId']];
            $text = $comment['text'];
            $createdAt = importDate($comment);
            $insertComment->bind_param('ssss', $id, $userId, $text, $createdAt);
            $insertComment->execute();
        }
        $insertComment->close();

        $insertPost = $database->prepare('INSERT INTO posts (id, user_id, title, content, created_at) VALUES (?, ?, ?, ?, ?)');
        foreach ($posts as $post) {
            $id = bin2hex(random_bytes(16));
            $userId = $userIds[$post['userId']];
            $title = $post['title'];
            $text = $post['text'];
            $createdAt = importDate($post);
            $insertPost->bind_param('sssss', $id, $userId, $title, $text, $createdAt);
            $insertPost->execute();
        }
        $insertPost->close();
        $database->commit();
    } catch (Throwable $error) {
        $database->rollback();
        throw $error;
    }

    fwrite(STDOUT, sprintf(
        "Importación terminada: %d cuentas, %d comentarios y %d publicaciones. Los JSON originales siguen intactos.\n",
        count($users),
        count($comments),
        count($posts)
    ));
} catch (Throwable $error) {
    error_log('Importación del Blog a MySQL: ' . $error->getMessage());
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
