<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/app.php';

requireLogin();

$usuarioId = (int) $_SESSION['usuario_id'];
$rolUsuario = $_SESSION['usuario_rol'] ?? '';

if ($rolUsuario === 'admin') {
    $stmtServicios = $pdo->query("
        SELECT 
            id,
            nombre,
            descripcion
        FROM servicios
        WHERE activo = 1
        ORDER BY nombre ASC
    ");
} else {
    $stmtServicios = $pdo->prepare("
        SELECT 
            s.id,
            s.nombre,
            s.descripcion
        FROM servicios s
        INNER JOIN usuario_servicio us ON us.servicio_id = s.id
        WHERE us.usuario_id = :usuario_id
        AND s.activo = 1
        ORDER BY s.nombre ASC
    ");

    $stmtServicios->execute([
        'usuario_id' => $usuarioId
    ]);
}

$servicios = $stmtServicios->fetchAll();

$totalServicios = count($servicios);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - ecomPruebas</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= BASE_URL ?>css/estilos.css">
</head>
<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="app-layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main-area">

        <main class="main-content">
            <div class="page-title">
                <h1>Página principal</h1>
                <p>Selecciona uno de tus servicios disponibles para acceder a sus formularios de prueba.</p>
            </div>

            <section class="dashboard-summary">
                <div class="summary-tile">
                    <span>Servicios disponibles</span>
                    <strong><?= (int) $totalServicios ?></strong>
                </div>

                <div class="summary-tile">
                    <span>Rol actual</span>
                    <strong><?= htmlspecialchars($rolUsuario) ?></strong>
                </div>
            </section>

            <?php if (empty($servicios)): ?>
                <section class="empty-state">
                    <h2>No tienes servicios asignados</h2>
                    <p>
                        Actualmente no tienes ningún servicio activo asociado a tu usuario.
                        Contacta con un administrador para solicitar acceso.
                    </p>
                </section>
            <?php else: ?>
                <section class="cards-grid services-grid">
                    <?php foreach ($servicios as $servicio): ?>
                        <a href="<?= BASE_URL ?>servicios/ver.php?id=<?= (int) $servicio['id'] ?>" class="service-card">
                            <div class="service-card-icon">
                                <?= strtoupper(substr($servicio['nombre'], 0, 1)) ?>
                            </div>

                            <div class="service-card-content">
                                <h2><?= htmlspecialchars($servicio['nombre']) ?></h2>
                                <p>
                                    <?= htmlspecialchars($servicio['descripcion'] ?: 'Accede a los formularios de prueba de este servicio.') ?>
                                </p>
                            </div>

                            <div class="service-card-arrow">
                                →
                            </div>
                        </a>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>
        </main>

        <?php include __DIR__ . '/includes/footer.php'; ?>

    </div>
</div>

</body>
</html>