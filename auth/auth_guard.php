<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';

function tp8RoleForUser(PDO $pdo, int $userId): ?string
{
    $query = $pdo->prepare(
        'SELECT r.name
         FROM user_roles AS ur
         INNER JOIN roles AS r ON r.id = ur.role_id
         WHERE ur.user_id = :user_id'
    );
    $query->execute([':user_id' => $userId]);
    $roles = $query->fetchAll(PDO::FETCH_COLUMN);

    if (in_array('admin', $roles, true)) {
        return 'admin';
    }
    if (in_array('usuario', $roles, true) || in_array('miembro', $roles, true)) {
        return 'usuario';
    }

    return null;
}

function tp8RequireAuth(PDO $pdo, ?string $requiredRole = null): array
{
    startDeftonesSession();
    $rawUserId = $_SESSION['usuario_id'] ?? null;
    $userId = is_int($rawUserId) || is_string($rawUserId)
        ? filter_var($rawUserId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;

    if ($userId === false) {
        header('Location: /auth/login.php?error=acceso_denegado', true, 303);
        exit;
    }

    $query = $pdo->prepare('SELECT id, full_name FROM users WHERE id = :id LIMIT 1');
    $query->execute([':id' => $userId]);
    $user = $query->fetch();
    if ($user === false) {
        unset($_SESSION['usuario_id'], $_SESSION['usuario_nombre'], $_SESSION['rol']);
        header('Location: /auth/login.php?error=acceso_denegado', true, 303);
        exit;
    }

    $role = tp8RoleForUser($pdo, (int)$user['id']);
    if ($role === null) {
        unset($_SESSION['usuario_id'], $_SESSION['usuario_nombre'], $_SESSION['rol']);
        header('Location: /auth/login.php?error=acceso_denegado', true, 303);
        exit;
    }

    $_SESSION['usuario_id'] = (int)$user['id'];
    $_SESSION['usuario_nombre'] = $user['full_name'];
    $_SESSION['rol'] = $role;

    if ($requiredRole !== null && $role !== $requiredRole) {
        http_response_code(403);
        exit('No tenés permisos para acceder a esta sección.');
    }

    return [
        'id' => (int)$user['id'],
        'nombre' => $user['full_name'],
        'rol' => $role,
    ];
}
