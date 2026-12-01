<?php
require_once __DIR__ . '/_bootstrap.php';
$user = tp8RequireAuth($pdo);

$titulo_pagina = 'Mi cuenta | Deftones';
$descripcion_pagina = 'Panel personal de usuario.';
$pagina_actual = 'auth';
$ruta_navegacion = '../html/';
$omitir_canonical = true;
$clase_body = 'tp8-auth-page';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="tp8-auth">
    <section class="article-container tp8-auth-card" aria-labelledby="dashboard-title">
        <p class="tp7-eyebrow">TP8 · SESIÓN ACTIVA</p>
        <h2 id="dashboard-title">Hola, <?= tp8Escape($user['nombre']) ?></h2>
        <p>Tu sesión está activa. Tu rol actual es <strong><?= tp8Escape($user['rol']) ?></strong>.</p>

        <?php if ($user['rol'] === 'admin'): ?>
            <p><a class="btn" href="admin_panel.php">Abrir panel de administración</a></p>
            <p><a class="btn btn-secondary" href="../admin/index.php">Gestionar publicaciones</a></p>
        <?php else: ?>
            <p>Tu cuenta tiene acceso al panel personal. El panel de administración está reservado para el rol admin.</p>
        <?php endif; ?>

        <form class="tp8-logout-form" action="logout.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= tp8Escape(currentCsrfToken()) ?>">
            <button class="btn btn-secondary" type="submit">Cerrar sesión</button>
        </form>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
