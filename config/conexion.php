<?php
declare(strict_types=1);

$settings = require __DIR__ . '/env.php';
foreach (['DB_HOST', 'DB_USER', 'DB_PASSWORD', 'TP6_DB_NAME'] as $key) {
    if (!isset($settings[$key])) {
        http_response_code(500);
        exit('Falta la configuración de PDO para la base TP6 en .env.');
    }
}

$dsn = sprintf(
    'mysql:host=%s;dbname=%s;charset=utf8mb4',
    $settings['DB_HOST'],
    $settings['TP6_DB_NAME']
);
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    return new PDO($dsn, $settings['DB_USER'], $settings['DB_PASSWORD'], $options);
} catch (PDOException $error) {
    error_log('Conexión PDO del TP7: ' . $error->getMessage());
    http_response_code(500);
    exit('No se pudo conectar con deftones_blog_tp6. Revisá .env, PDO MySQL y los permisos del usuario de MySQL.');
}
