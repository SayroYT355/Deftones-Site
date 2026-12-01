<?php
require_once __DIR__ . '/_bootstrap.php';
$user = tp8RequireAuth($pdo, 'admin');

$titulo_pagina = 'Panel de administración | Deftones';
$descripcion_pagina = 'Área protegida para cuentas con rol administrador.';
$pagina_actual = 'auth';
$ruta_navegacion = '../html/';
$omitir_canonical = true;
$clase_body = 'tp8-auth-page';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="tp8-auth">
    <section class="article-container tp8-auth-card" aria-labelledby="admin-title">
        <p class="tp7-eyebrow">TP8 · ACCESO RESTRINGIDO · ADMIN</p>
        <h2 id="admin-title">Panel de administración</h2>
        <p>Acceso autorizado para <?= tp8Escape($user['nombre']) ?>. Esta vista comprueba el rol actual en MySQL.</p>
        <p><a class="btn" href="../admin/index.php">Administrar publicaciones del TP7</a></p>
        <p><a class="btn btn-secondary" href="dashboard.php">Volver a mi cuenta</a></p>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
