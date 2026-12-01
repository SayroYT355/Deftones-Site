<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';

try {
    $database = databaseConnection();
    $tables = [];
    $result = $database->query(
        "SELECT table_name
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name IN ('users', 'posts', 'comments')"
    );
    while ($row = $result->fetch_assoc()) $tables[] = $row['table_name'];
    $result->free();

    if (count($tables) !== 3) {
        fwrite(STDERR, "Conexión correcta, pero no se encontraron las tres tablas esperadas.\n");
        exit(1);
    }

    $requiredColumns = [
        'users' => ['id', 'username', 'password_hash', 'created_at'],
        'posts' => ['id', 'user_id', 'title', 'content', 'created_at'],
        'comments' => ['id', 'user_id', 'content', 'created_at'],
    ];
    $columns = [];
    $result = $database->query(
        "SELECT table_name, column_name
         FROM information_schema.columns
         WHERE table_schema = DATABASE()
           AND table_name IN ('users', 'posts', 'comments')"
    );
    while ($row = $result->fetch_assoc()) $columns[$row['table_name']][] = $row['column_name'];
    $result->free();
    foreach ($requiredColumns as $table => $tableColumns) {
        if (array_diff($tableColumns, $columns[$table] ?? [])) {
            fwrite(STDERR, "Conexión correcta, pero falta una columna requerida para el Blog en MySQL.\n");
            exit(1);
        }
    }

    fwrite(STDOUT, "Conexión MySQL correcta. Las tablas users, posts y comments están listas.\n");
} catch (Throwable $error) {
    error_log('Comprobación de base de datos: ' . $error->getMessage());
    fwrite(STDERR, "No se pudo conectar a MySQL. Revisá .env y que MySQL esté iniciado en XAMPP.\n");
    exit(1);
}
