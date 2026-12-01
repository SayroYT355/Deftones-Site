<?php
require_once __DIR__ . '/_bootstrap.php';
tp8RequirePost();

$_SESSION = [];
$cookie = session_get_cookie_params();
$cookieOptions = [
    'expires' => time() - 42000,
    'path' => $cookie['path'],
    'secure' => $cookie['secure'],
    'httponly' => $cookie['httponly'],
    'samesite' => $cookie['samesite'] ?? 'Lax',
];
if ($cookie['domain'] !== '') {
    $cookieOptions['domain'] = $cookie['domain'];
}
setcookie(session_name(), '', $cookieOptions);
session_destroy();

header('Location: /auth/login.php?cerrado=1', true, 303);
exit;
