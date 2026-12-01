<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('El módulo CRUD del TP7 solo está disponible desde esta computadora.');
}

sendSiteSecurityHeaders();
startDeftonesSession();
$pdo = require __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../auth/auth_guard.php';
tp8RequireAuth($pdo, 'admin');

function tp7Escape(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function tp7PostString(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function tp7RequirePost(): void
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

function tp7FormOptions(PDO $pdo): array
{
    $categoriesQuery = $pdo->prepare('SELECT id, name FROM categories ORDER BY name');
    $categoriesQuery->execute();
    $statusesQuery = $pdo->prepare('SELECT id, name FROM post_statuses ORDER BY name');
    $statusesQuery->execute();
    $usersQuery = $pdo->prepare('SELECT id, full_name, username FROM users ORDER BY full_name, id');
    $usersQuery->execute();

    return [
        'categories' => $categoriesQuery->fetchAll(),
        'statuses' => $statusesQuery->fetchAll(),
        'users' => $usersQuery->fetchAll(),
    ];
}

function tp7HasOption(array $options, int $id): bool
{
    foreach ($options as $option) {
        if ((int)$option['id'] === $id) {
            return true;
        }
    }

    return false;
}

function tp7PositiveId(string $value): ?int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

function tp7Length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function tp7ValidatePost(array &$values, array $options): array
{
    $errors = [];

    if (preg_match('//u', $values['title']) !== 1 || tp7Length($values['title']) < 4 || tp7Length($values['title']) > 120) {
        $errors[] = 'El título debe tener entre 4 y 120 caracteres válidos.';
    }
    if (preg_match('//u', $values['content']) !== 1 || tp7Length($values['content']) < 20 || tp7Length($values['content']) > 10000) {
        $errors[] = 'El contenido debe tener entre 20 y 10.000 caracteres válidos.';
    }

    foreach (['category_id' => 'categories', 'status_id' => 'statuses', 'author_id' => 'users'] as $field => $optionKey) {
        $id = tp7PositiveId((string)$values[$field]);
        if ($id === null || !tp7HasOption($options[$optionKey], $id)) {
            $errors[] = 'Elegí una categoría, un estado y un autor válidos.';
        } else {
            $values[$field] = $id;
        }
    }

    return array_values(array_unique($errors));
}

function tp7UniqueSlug(PDO $pdo, string $title, ?int $excludeId = null): string
{
    $asciiTitle = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title);
    $slug = strtolower((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $asciiTitle === false ? $title : $asciiTitle));
    $slug = trim($slug, '-');
    $base = substr($slug !== '' ? $slug : 'publicacion', 0, 120);
    $suffix = 1;

    do {
        $candidate = $suffix === 1 ? $base : $base . '-' . $suffix;
        if ($excludeId === null) {
            $query = $pdo->prepare('SELECT id FROM posts WHERE slug = :slug');
            $query->execute([':slug' => $candidate]);
        } else {
            $query = $pdo->prepare('SELECT id FROM posts WHERE slug = :slug AND id <> :id');
            $query->execute([':slug' => $candidate, ':id' => $excludeId]);
        }
        $exists = $query->fetchColumn() !== false;
        $suffix++;
    } while ($exists);

    return $candidate;
}

function tp7Redirect(string $status): never
{
    header('Location: index.php?status=' . rawurlencode($status), true, 303);
    exit;
}
