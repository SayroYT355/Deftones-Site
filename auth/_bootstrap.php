<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/auth_guard.php';

sendSiteSecurityHeaders();
startDeftonesSession();
$pdo = require __DIR__ . '/../config/conexion.php';

function tp8Escape(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function tp8Input(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

function tp8TextInput(string $key): string
{
    return trim(tp8Input($key));
}

function tp8Length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function tp8RequirePost(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit('Método no permitido.');
    }

    if (!csrfTokenMatches($_POST)) {
        http_response_code(403);
        exit('El formulario venció o no es válido. Volvé a cargar la página e intentá nuevamente.');
    }
}
