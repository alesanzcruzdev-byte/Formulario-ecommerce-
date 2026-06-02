<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();

$usuarioId = (int) $_SESSION['usuario_id'];
$rolUsuario = $_SESSION['usuario_rol'] ?? '';

$servicioId = (int) ($_GET['id'] ?? 0);

if ($servicioId <= 0) {
    header('Location: ' . BASE_URL . 'dashboard.php');
    exit;
}

if ($rolUsuario === 'admin') {
    $stmtServicio = $pdo->prepare("
        SELECT 
            id,
            nombre,
            descripcion,
            activo,
            created_at,
            updated_at
        FROM servicios
        WHERE id = :id
        AND activo = 1
        LIMIT 1
    ");

    $stmtServicio->execute([
        'id' => $servicioId
    ]);
} else {
    $stmtServicio = $pdo->prepare("
        SELECT 
            s.id,
            s.nombre,
            s.descripcion,
            s.activo,
            s.created_at,
            s.updated_at
        FROM servicios s
        INNER JOIN usuario_servicio us ON us.servicio_id = s.id
        WHERE s.id = :id
        AND us.usuario_id = :usuario_id
        AND s.activo = 1
        LIMIT 1
    ");

    $stmtServicio->execute([
        'id' => $servicioId,
        'usuario_id' => $usuarioId
    ]);
}

$servicio = $stmtServicio->fetch();

if (!$servicio) {
    http_response_code(403);
    echo 'No tienes permiso para acceder a este servicio o el servicio no está activo.';
    exit;
}

$stmtHerramientas = $pdo->prepare("
    SELECT 
        id,
        tipo,
        nombre,
        descripcion,
        ruta,
        orden
    FROM formularios
    WHERE servicio_id = :servicio_id
    AND activo = 1
    ORDER BY tipo ASC, orden ASC, nombre ASC
");

$stmtHerramientas->execute([
    'servicio_id' => $servicioId
]);

$herramientas = $stmtHerramientas->fetchAll();

$formularios = array_filter($herramientas, function ($item) {
    return $item['tipo'] === 'formulario';
});

$simuladores = array_filter($herramientas, function ($item) {
    return $item['tipo'] === 'simulador';
});

$tools = array_filter($herramientas, function ($item) {
    return $item['tipo'] === 'herramienta';
});

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($servicio['nombre']) ?> - ecomPruebas</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= BASE_URL ?>css/estilos.css">
</head>

<body>

    <?php include __DIR__ . '/../includes/header.php'; ?>

    <div class="app-layout">

        <?php include __DIR__ . '/../includes/sidebar.php'; ?>

        <div class="main-area">

            <main class="main-content">
                <div class="page-header-actions">
                    <div class="page-title">
                        <h1><?= htmlspecialchars($servicio['nombre']) ?></h1>
                        <p>
                            <?= htmlspecialchars($servicio['descripcion'] ?: 'Servicio disponible para formularios de pruebas.') ?>
                        </p>
                    </div>

                    <a href="<?= BASE_URL ?>dashboard.php" class="btn-secondary-link">
                        Volver al dashboard
                    </a>
                </div>

                <section class="service-detail-hero">
                    <div>
                        <span class="summary-label">Servicio</span>
                        <strong><?= htmlspecialchars($servicio['nombre']) ?></strong>
                    </div>

                    <div>
                        <span class="summary-label">Estado</span>
                        <strong>Activo</strong>
                    </div>

                    <div>
                        <span class="summary-label">Formularios disponibles</span>
                        <strong><?= count($formularios) ?></strong>
                    </div>
                </section>

                <section class="service-sections-grid">
                    <article class="service-section-card">
                        <div class="section-card-header">
                            <div>
                                <h2>Formularios de prueba</h2>
                                <p>Desde aquí accederás a los formularios asociados a este servicio.</p>
                            </div>
                        </div>

                        <?php if (empty($formularios)): ?>
                            <div class="empty-state compact">
                                <h3>Sin formularios configurados</h3>
                                <p>
                                    Todavía no hay formularios activos asociados a este servicio.
                                    Cuando creemos la gestión de formularios, aparecerán aquí automáticamente.
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="form-list">
                                <?php foreach ($formularios as $formulario): ?>
                                    <a href="<?= BASE_URL . htmlspecialchars($formulario['ruta']) ?>" class="form-list-item">
                                        <strong><?= htmlspecialchars($formulario['nombre']) ?></strong>
                                        <span><?= htmlspecialchars($formulario['descripcion'] ?: 'Abrir formulario de prueba') ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </article>

                    <article class="service-section-card">
                        <div class="section-card-header">
                            <div>
                                <h2>Histórico del servicio</h2>
                                <p>Consulta de operaciones realizadas dentro de este servicio.</p>
                            </div>
                        </div>

                        <div class="empty-state compact">
                            <h3>Histórico de operaciones</h3>
                            <p>
                                Consulta las operaciones preparadas y enviadas desde los formularios de este servicio.
                            </p>

                            <div class="form-actions" style="margin-top: 18px;">
                                <a href="<?= BASE_URL ?>servicios/historico.php?id=<?= (int)$servicio['id'] ?>" class="btn-primary-link">
                                    Ver histórico
                                </a>
                            </div>
                        </div>
                    </article>

                    <article class="service-section-card">
                        <div class="section-card-header">
                            <div>
                                <h2>Simuladores</h2>
                                <p>Herramientas visuales para entender el flujo de pago sin lanzar operaciones reales.</p>
                            </div>
                        </div>

                        <?php if (empty($simuladores)): ?>
                            <div class="empty-state compact">
                                <h3>Sin simuladores configurados</h3>
                                <p>
                                    Todavía no hay simuladores activos asociados a este servicio.
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="form-list">
                                <?php foreach ($simuladores as $simulador): ?>
                                    <a href="<?= BASE_URL . $simulador['ruta'] ?>" class="form-list-item">
                                        <strong><?= htmlspecialchars($simulador['nombre']) ?></strong>
                                        <span>
                                            <?= htmlspecialchars($simulador['descripcion'] ?: 'Abrir simulador') ?>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </article>

                    <article class="service-section-card">
                        <div class="section-card-header">
                            <div>
                                <h2>Herramientas</h2>
                                <p>Utilidades técnicas para depurar parámetros, codificaciones y firmas Redsys.</p>
                            </div>
                        </div>

                        <?php if (empty($tools)): ?>
                            <div class="empty-state compact">
                                <h3>Sin herramientas configuradas</h3>
                                <p>Todavía no hay herramientas activas asociadas a este servicio.</p>
                            </div>
                        <?php else: ?>
                            <div class="form-list">
                                <?php foreach ($tools as $tool): ?>
                                    <a href="<?= BASE_URL . $tool['ruta'] ?>" class="form-list-item">
                                        <strong><?= htmlspecialchars($tool['nombre']) ?></strong>
                                        <span>
                                            <?= htmlspecialchars($tool['descripcion'] ?: 'Abrir herramienta') ?>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </article>


                </section>
            </main>

            <?php include __DIR__ . '/../includes/footer.php'; ?>

        </div>
    </div>

</body>

</html>