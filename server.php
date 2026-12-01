<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/config/database.php';

const BODY_LIMIT = 81920;

function respond(int $status, array $payload): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    sendSiteSecurityHeaders();
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function body(): array {
    $contentType = strtolower(trim(explode(';', (string)($_SERVER['CONTENT_TYPE'] ?? ''), 2)[0]));
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > BODY_LIMIT) respond(413, ['error' => 'El formulario es demasiado grande.']);
    if ($contentType === 'application/x-www-form-urlencoded' || $contentType === 'multipart/form-data') {
        return $_POST;
    }
    if ($contentType !== 'application/json') respond(415, ['error' => 'El formato de la solicitud no está permitido.']);
    $raw = file_get_contents('php://input', false, null, 0, BODY_LIMIT + 1);
    if ($raw === false || strlen($raw) > BODY_LIMIT) respond(413, ['error' => 'El formulario es demasiado grande.']);
    try {
        $data = json_decode($raw ?: '{}', false, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        respond(400, ['error' => 'El formato de la solicitud no es válido.']);
    }
    if (!$data instanceof stdClass) respond(400, ['error' => 'El formato de la solicitud no es válido.']);
    return get_object_vars($data);
}
function finishAuth(int $status, array $user): never {
    if (str_starts_with(strtolower((string)($_SERVER['CONTENT_TYPE'] ?? '')), 'application/x-www-form-urlencoded')) {
        header('Location: /html/blog.php', true, 303);
        exit;
    }
    respond($status, ['user' => safeUser($user), 'csrfToken' => currentCsrfToken()]);
}
function lengthOf(string $value): int { return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value); }
function stringField(array $input, string $key): string {
    $value = $input[$key] ?? '';
    if (!is_string($value)) respond(400, ['error' => 'El formato de uno de los campos no es válido.']);
    return $value;
}
function validUtf8(string $value): bool {
    return preg_match('//u', $value) === 1;
}
function getUser(mysqli $database): ?array {
    $id = $_SESSION['user_id'] ?? '';
    if (!is_string($id)) return null;
    $statement = $database->prepare('SELECT id, username FROM users WHERE id = ? LIMIT 1');
    $statement->bind_param('s', $id);
    $statement->execute();
    $statement->bind_result($userId, $username);
    $found = $statement->fetch();
    $statement->close();
    return $found ? ['id' => $userId, 'username' => $username] : null;
}
function safeUser(?array $user): ?array {
    if (!$user || !is_string($user['id'] ?? null) || !is_string($user['username'] ?? null)) return null;
    return ['id' => $user['id'], 'username' => $user['username']];
}
function verifyStoredPassword(array $user, string $password): ?bool {
    $stored = $user['passwordHash'] ?? '';
    if (!is_string($stored)) return false;
    if (preg_match('/^legacy-scrypt:([a-f0-9]{32}):([a-f0-9]{128})$/i', $stored, $legacy)) {
        if (!function_exists('sodium_crypto_pwhash_scryptsalsa208sha256')) return null;
        $derived = sodium_crypto_pwhash_scryptsalsa208sha256(
            64,
            $password,
            $legacy[1],
            SODIUM_CRYPTO_PWHASH_SCRYPTSALSA208SHA256_OPSLIMIT_INTERACTIVE,
            SODIUM_CRYPTO_PWHASH_SCRYPTSALSA208SHA256_MEMLIMIT_INTERACTIVE
        );
        return hash_equals(hex2bin($legacy[2]), $derived);
    }
    if (str_starts_with($stored, '$')) return password_verify($password, $stored);
    // Accounts from the Node version may still have the original hash and salt in JSON backups.
    $salt = $user['salt'] ?? '';
    if (preg_match('/^[a-f0-9]{128}$/i', $stored) && is_string($salt) && strlen($salt) === 32) {
        if (!function_exists('sodium_crypto_pwhash_scryptsalsa208sha256')) return null;
        $derived = sodium_crypto_pwhash_scryptsalsa208sha256(
            64,
            $password,
            $salt,
            SODIUM_CRYPTO_PWHASH_SCRYPTSALSA208SHA256_OPSLIMIT_INTERACTIVE,
            SODIUM_CRYPTO_PWHASH_SCRYPTSALSA208SHA256_MEMLIMIT_INTERACTIVE
        );
        return hash_equals(hex2bin($stored), $derived);
    }
    return false;
}
function findUserByUsername(mysqli $database, string $username): ?array {
    $statement = $database->prepare('SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
    $statement->bind_param('s', $username);
    $statement->execute();
    $statement->bind_result($id, $storedUsername, $passwordHash);
    $found = $statement->fetch();
    $statement->close();
    if (!$found) return null;
    return [
        'id' => $id,
        'username' => $storedUsername,
        'passwordHash' => $passwordHash,
    ];
}
function insertUser(mysqli $database, string $id, string $username, string $passwordHash): void {
    $createdAt = gmdate('Y-m-d H:i:s');
    $statement = $database->prepare('INSERT INTO users (id, username, password_hash, created_at) VALUES (?, ?, ?, ?)');
    $statement->bind_param('ssss', $id, $username, $passwordHash, $createdAt);
    $statement->execute();
    $statement->close();
}
function updateUserPasswordHash(mysqli $database, string $id, string $passwordHash): void {
    $statement = $database->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $statement->bind_param('ss', $passwordHash, $id);
    $statement->execute();
    $statement->close();
}
function dateForApi(string $date): string {
    $timestamp = strtotime($date . ' UTC');
    if ($timestamp === false) throw new RuntimeException('MySQL devolvió una fecha inválida.');
    return gmdate('c', $timestamp);
}
function readComments(mysqli $database): array {
    $result = $database->query(
        'SELECT c.id, c.user_id, u.username, c.content, c.created_at
         FROM comments c
         INNER JOIN users u ON u.id = c.user_id
         ORDER BY c.created_at DESC, c.id DESC'
    );
    $comments = [];
    while ($row = $result->fetch_assoc()) {
        $comments[] = [
            'id' => $row['id'],
            'userId' => $row['user_id'],
            'username' => $row['username'],
            'text' => $row['content'],
            'createdAt' => dateForApi($row['created_at']),
        ];
    }
    $result->free();
    return $comments;
}
function insertComment(mysqli $database, string $id, string $userId, string $username, string $text): array {
    $createdAt = gmdate('Y-m-d H:i:s');
    $statement = $database->prepare('INSERT INTO comments (id, user_id, content, created_at) VALUES (?, ?, ?, ?)');
    $statement->bind_param('ssss', $id, $userId, $text, $createdAt);
    $statement->execute();
    $statement->close();
    return ['id' => $id, 'userId' => $userId, 'username' => $username, 'text' => $text, 'createdAt' => gmdate('c')];
}
function readPosts(mysqli $database): array {
    $result = $database->query(
        'SELECT p.id, p.user_id, u.username, p.title, p.content, p.created_at
         FROM posts p
         INNER JOIN users u ON u.id = p.user_id
         ORDER BY p.created_at DESC, p.id DESC'
    );
    $posts = [];
    while ($row = $result->fetch_assoc()) {
        $posts[] = [
            'id' => $row['id'],
            'userId' => $row['user_id'],
            'username' => $row['username'],
            'title' => $row['title'],
            'text' => $row['content'],
            'createdAt' => dateForApi($row['created_at']),
        ];
    }
    $result->free();
    return $posts;
}
function insertPost(mysqli $database, string $id, string $userId, string $username, string $title, string $text): array {
    $createdAt = gmdate('Y-m-d H:i:s');
    $statement = $database->prepare('INSERT INTO posts (id, user_id, title, content, created_at) VALUES (?, ?, ?, ?, ?)');
    $statement->bind_param('sssss', $id, $userId, $title, $text, $createdAt);
    $statement->execute();
    $statement->close();
    return ['id' => $id, 'userId' => $userId, 'username' => $username, 'title' => $title, 'text' => $text, 'createdAt' => gmdate('c')];
}

function api(string $path): void {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['GET','POST'], true)) { header('Allow: GET, POST'); respond(405,['error'=>'Método no permitido.']); }
    startDeftonesSession();
    $database = databaseConnection();
    $input = [];
    if ($method === 'POST' && in_array($path, ['/api/register', '/api/login', '/api/logout', '/api/comments', '/api/posts'], true)) {
        $input = body();
        if (!csrfTokenMatches($input)) respond(403, ['error' => 'La sesión del formulario venció. Actualizá la página e intentá nuevamente.']);
    }

    if ($path === '/api/session' && $method === 'GET') {
        respond(200, ['user' => getUser($database), 'csrfToken' => currentCsrfToken()]);
    }

    if ($path === '/api/register' && $method === 'POST') {
        $name = trim(stringField($input, 'username')); $pass = stringField($input, 'password');
        if (!validUtf8($name) || !preg_match('/^[\p{L}\p{N}_.-]{3,24}$/u',$name)) respond(400,['error'=>'El usuario debe tener entre 3 y 24 caracteres (letras, números, punto, guion o guion bajo).']);
        if (!validUtf8($pass)) respond(400,['error'=>'La contraseña tiene un formato no válido.']);
        if (lengthOf($pass)<8 || lengthOf($pass)>128) respond(400,['error'=>'La contraseña debe tener entre 8 y 128 caracteres.']);
        $user = ['id' => bin2hex(random_bytes(16)), 'username' => $name];
        try {
            insertUser($database, $user['id'], $name, password_hash($pass, PASSWORD_DEFAULT));
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() === 1062) respond(409, ['error' => 'Ese nombre de usuario ya está registrado.']);
            throw $error;
        }
        session_regenerate_id(true); $_SESSION['user_id']=$user['id'];
        rotateCsrfToken();
        finishAuth(201,$user);
    }
    if ($path === '/api/login' && $method === 'POST') {
        $name = trim(stringField($input, 'username')); $pass = stringField($input, 'password'); $user = null;
        if (!validUtf8($name) || !validUtf8($pass)) respond(400,['error'=>'El usuario o la contraseña tienen un formato no válido.']);
        $user = findUserByUsername($database, $name);
        $verified = $user ? verifyStoredPassword($user, $pass) : false;
        if ($verified === null) respond(503,['error'=>'Para validar cuentas anteriores activá la extensión sodium de PHP.']);
        if (!$user || !$verified) respond(401,['error'=>'Usuario o contraseña incorrectos.']);
        if (!str_starts_with($user['passwordHash'], '$')) updateUserPasswordHash($database, $user['id'], password_hash($pass, PASSWORD_DEFAULT));
        session_regenerate_id(true); $_SESSION['user_id']=$user['id']; rotateCsrfToken(); finishAuth(200,$user);
    }
    if ($path === '/api/logout' && $method === 'POST') {
        $_SESSION=[];
        if (ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(),'', ['expires'=>time()-42000,'path'=>$p['path'],'secure'=>$p['secure'],'httponly'=>$p['httponly'],'samesite'=>$p['samesite'] ?? 'Lax']); }
        session_destroy(); respond(200,['ok'=>true]);
    }
    if ($path === '/api/comments' && $method === 'GET') {
        respond(200, ['comments' => readComments($database)]);
    }
    if ($path === '/api/comments' && $method === 'POST') {
        $user = getUser($database); if (!$user) respond(401,['error'=>'Iniciá sesión para publicar un comentario.']);
        $text = trim(stringField($input, 'text'));
        if (!validUtf8($text) || lengthOf($text)<2 || lengthOf($text)>1000) respond(400,['error'=>'El comentario debe tener entre 2 y 1000 caracteres.']);
        $item = insertComment($database, bin2hex(random_bytes(16)), $user['id'], $user['username'], $text);
        respond(201, ['comment' => $item]);
    }
    if ($path === '/api/posts' && $method === 'GET') {
        respond(200, ['posts' => readPosts($database)]);
    }
    if ($path === '/api/posts' && $method === 'POST') {
        $user = getUser($database); if (!$user) respond(401,['error'=>'Iniciá sesión para publicar tu blog.']);
        $title = trim(stringField($input, 'title')); $text = trim(stringField($input, 'text'));
        if (!validUtf8($title) || lengthOf($title)<4 || lengthOf($title)>120) respond(400,['error'=>'El título debe tener entre 4 y 120 caracteres.']);
        if (!validUtf8($text) || lengthOf($text)<20 || lengthOf($text)>10000) respond(400,['error'=>'La publicación debe tener entre 20 y 10.000 caracteres.']);
        $item = insertPost($database, bin2hex(random_bytes(16)), $user['id'], $user['username'], $title, $text);
        respond(201, ['post' => $item]);
    }
    respond(404,['error'=>'Ruta de API inexistente.']);
}

if (PHP_SAPI === 'cli-server') {
    sendSiteSecurityHeaders();
    $path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';
    if(str_starts_with($path,'/api/')) {
        try { api($path); } catch(Throwable $e) { error_log('API PHP local: '.$e->getMessage()); respond(500,['error'=>'Ocurrió un error al procesar la solicitud.']); }
    }
    $decoded=rawurldecode($path);
    if ($decoded === '/') return false;
    $phpPages = [
        '/index.php',
        '/auth/admin_panel.php',
        '/auth/dashboard.php',
        '/auth/login.php',
        '/auth/logout.php',
        '/auth/registro.php',
        '/admin/crear.php',
        '/admin/editar.php',
        '/admin/eliminar.php',
        '/admin/index.php',
        '/html/biografia.php',
        '/html/blog.php',
        '/html/contacto.php',
        '/html/curso.php',
        '/html/discografia.php',
        '/html/faq.php',
        '/html/galeria.php',
        '/html/index.php',
        '/html/integrantes.php',
        '/html/nosotros.php',
        '/html/noticias.php',
        '/html/tienda.php',
        '/html/tours.php',
        '/html/videoclips.php',
        '/clase5/index.php',
    ];
    if (in_array($decoded, $phpPages, true)) return false;
    if(str_contains($decoded,"\0")||preg_match('#(^|/)(\.git|data)(/|$)#i',$decoded)||preg_match('/\.php(?:$|\/)/i',$decoded)) { http_response_code(404); exit('Not found'); }
    $candidate=realpath(__DIR__.DIRECTORY_SEPARATOR.ltrim(str_replace(['/','\\'],DIRECTORY_SEPARATOR,$decoded),DIRECTORY_SEPARATOR));
    if($candidate!==false&&str_starts_with($candidate,__DIR__.DIRECTORY_SEPARATOR)&&is_file($candidate)) {
        if (strtolower(pathinfo($candidate, PATHINFO_EXTENSION)) === 'mp4' && isset($_SERVER['HTTP_RANGE'])) {
            $size = filesize($candidate);
            if (!preg_match('/^bytes=(\d*)-(\d*)$/', trim($_SERVER['HTTP_RANGE']), $range) || ($range[1] === '' && $range[2] === '')) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);
                exit;
            }
            if ($range[1] === '') {
                $start = max(0, $size - (int)$range[2]);
                $end = $size - 1;
            } else {
                $start = (int)$range[1];
                $end = $range[2] === '' ? $size - 1 : min((int)$range[2], $size - 1);
            }
            if ($start >= $size || $start > $end) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);
                exit;
            }
            http_response_code(206);
            header('Content-Type: video/mp4');
            header('Accept-Ranges: bytes');
            header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
            header('Content-Length: ' . ($end - $start + 1));
            header('Cache-Control: no-store');
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
                $stream = fopen($candidate, 'rb');
                fseek($stream, $start);
                $remaining = $end - $start + 1;
                while ($remaining > 0 && !feof($stream)) {
                    $chunk = fread($stream, min(8192, $remaining));
                    if ($chunk === false || $chunk === '') break;
                    echo $chunk;
                    $remaining -= strlen($chunk);
                }
                fclose($stream);
            }
            exit;
        }
        return false;
    }
}
http_response_code(404); echo 'Not found';
