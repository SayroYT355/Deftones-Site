<?php
declare(strict_types=1);

function databaseConnection(): mysqli {
    static $connection = null;
    if ($connection instanceof mysqli) return $connection;

    $settings = require __DIR__ . '/env.php';
    foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'] as $key) {
        if (!isset($settings[$key])) {
            throw new RuntimeException('Falta la configuración de MySQL en .env.');
        }
    }

    if (!extension_loaded('mysqli')) {
        throw new RuntimeException('La extensión mysqli de PHP no está habilitada.');
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $connection = new mysqli(
        $settings['DB_HOST'],
        $settings['DB_USER'],
        $settings['DB_PASSWORD'],
        $settings['DB_NAME']
    );
    $connection->set_charset('utf8mb4');
    $connection->query("SET time_zone = '+00:00'");

    return $connection;
}
