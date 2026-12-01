<?php
require_once __DIR__ . '/_bootstrap.php';

$values = [
    'full_name' => '',
    'username' => '',
    'email' => '',
];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    tp8RequirePost();
    $values['full_name'] = tp8TextInput('full_name');
    $values['username'] = tp8TextInput('username');
    $values['email'] = strtolower(tp8TextInput('email'));
    $password = tp8Input('password');

    if (preg_match('//u', $values['full_name']) !== 1 || tp8Length($values['full_name']) < 2 || tp8Length($values['full_name']) > 120) {
        $errors[] = 'El nombre debe tener entre 2 y 120 caracteres válidos.';
    }
    if (preg_match('/^[\p{L}\p{N}_.-]{3,24}$/u', $values['username']) !== 1) {
        $errors[] = 'El usuario debe tener entre 3 y 24 caracteres: letras, números, punto, guion o guion bajo.';
    }
    if (strlen($values['email']) > 254 || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'Ingresá un correo electrónico válido.';
    }
    if (preg_match('//u', $password) !== 1 || tp8Length($password) < 12 || strlen($password) > 72) {
        $errors[] = 'La contraseña debe tener al menos 12 caracteres y no superar 72 bytes.';
    }

    if ($errors === []) {
        try {
            $emailCheck = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $emailCheck->execute([':email' => $values['email']]);
            if ($emailCheck->fetchColumn() !== false) {
                $errors[] = 'Ese correo ya está registrado.';
            } else {
                $roleQuery = $pdo->prepare(
                    'SELECT id, name
                     FROM roles
                     WHERE name IN (:user_role, :legacy_role)
                     ORDER BY CASE WHEN name = :preferred_role THEN 0 ELSE 1 END
                     LIMIT 1'
                );
                $roleQuery->execute([
                    ':user_role' => 'usuario',
                    ':legacy_role' => 'miembro',
                    ':preferred_role' => 'usuario',
                ]);
                $role = $roleQuery->fetch();

                if ($role === false) {
                    $errors[] = 'No está configurado el rol de usuario en la base TP6.';
                } else {
                    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                    $pdo->beginTransaction();
                    $createUser = $pdo->prepare(
                        'INSERT INTO users (username, email, password_hash, full_name)
                         VALUES (:username, :email, :password_hash, :full_name)'
                    );
                    $createUser->execute([
                        ':username' => $values['username'],
                        ':email' => $values['email'],
                        ':password_hash' => $passwordHash,
                        ':full_name' => $values['full_name'],
                    ]);
                    $userId = (int)$pdo->lastInsertId();
                    $assignRole = $pdo->prepare(
                        'INSERT INTO user_roles (user_id, role_id)
                         VALUES (:user_id, :role_id)'
                    );
                    $assignRole->execute([
                        ':user_id' => $userId,
                        ':role_id' => (int)$role['id'],
                    ]);
                    $pdo->commit();
                    header('Location: /auth/login.php?registrado=1', true, 303);
                    exit;
                }
            }
        } catch (PDOException $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('TP8 al registrar un usuario: ' . $error->getMessage());
            $errors[] = $error->getCode() === '23000'
                ? 'Ese correo o nombre de usuario ya está registrado.'
                : 'No se pudo completar el registro. Revisá la conexión y volvé a intentar.';
        }
    }
}

$titulo_pagina = 'Registro de usuario | Deftones';
$descripcion_pagina = 'Creá una cuenta para acceder al módulo protegido del sitio.';
$pagina_actual = 'auth';
$ruta_navegacion = '../html/';
$omitir_canonical = true;
$clase_body = 'tp8-auth-page';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="tp8-auth">
    <section class="article-container tp8-auth-card" aria-labelledby="register-title">
        <p class="tp7-eyebrow">TP8 · CUENTA DE USUARIO</p>
        <h2 id="register-title">Crear cuenta</h2>
        <p>La contraseña se almacena como hash bcrypt. El registro asigna un rol de usuario; los permisos de administrador se otorgan por separado.</p>

        <?php foreach ($errors as $error): ?>
            <p class="tp7-message tp7-message-error" role="alert"><?= tp8Escape($error) ?></p>
        <?php endforeach; ?>

        <form class="blog-form tp8-auth-form" method="post" autocomplete="on">
            <input type="hidden" name="csrf_token" value="<?= tp8Escape(currentCsrfToken()) ?>">
            <label for="register-full-name">Nombre y apellido
                <input id="register-full-name" name="full_name" type="text" minlength="2" maxlength="120" autocomplete="name" required value="<?= tp8Escape($values['full_name']) ?>">
            </label>
            <label for="register-username">Nombre de usuario
                <input id="register-username" name="username" type="text" minlength="3" maxlength="24" autocomplete="username" required value="<?= tp8Escape($values['username']) ?>">
            </label>
            <label for="register-email">Correo electrónico
                <input id="register-email" name="email" type="email" maxlength="254" autocomplete="email" required value="<?= tp8Escape($values['email']) ?>">
            </label>
            <label for="register-password">Contraseña
                <input id="register-password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
                <span>Usá al menos 12 caracteres.</span>
            </label>
            <button class="btn" type="submit">Registrarme</button>
        </form>

        <p class="tp8-auth-links">¿Ya tenés cuenta? <a href="login.php">Iniciá sesión</a>.</p>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
