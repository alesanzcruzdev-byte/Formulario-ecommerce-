<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();
requirePermiso($pdo, 'gestionar_servicios');

$stmt = $pdo->query("
    SELECT 
        s.id,
        s.nombre,
        s.descripcion,
        s.activo,
        s.created_at,
        s.updated_at,
        COUNT(DISTINCT us.usuario_id) AS total_usuarios
    FROM servicios s
    LEFT JOIN usuario_servicio us ON us.servicio_id = s.id
    GROUP BY 
        s.id,
        s.nombre,
        s.descripcion,
        s.activo,
        s.created_at,
        s.updated_at
    ORDER BY s.nombre ASC
");

$servicios = $stmt->fetchAll();

function formatearFechaServicio(?string $fecha): string
{
    if (!$fecha) {
        return 'Sin registro';
    }

    return date('d/m/Y H:i', strtotime($fecha));
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Servicios - ecomPruebas</title>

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
                    <h1>Servicios</h1>
                    <p>Gestiona los servicios que agruparán los formularios de pruebas.</p>
                </div>

                <a href="<?= BASE_URL ?>admin/servicios_crear.php" class="btn-primary-link">
                    Crear servicio
                </a>
            </div>

            <section class="table-card">
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Servicio</th>
                                <th>Descripción</th>
                                <th>Usuarios asignados</th>
                                <th>Estado</th>
                                <th>Creado</th>
                                <th>Última modificación</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($servicios)): ?>
                                <tr>
                                    <td colspan="7" class="table-empty">
                                        No hay servicios creados.
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($servicios as $servicio): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($servicio['nombre']) ?></strong>
                                    </td>
                                    <td><?= htmlspecialchars($servicio['descripcion'] ?? 'Sin descripción') ?></td>
                                    <td><?= (int)$servicio['total_usuarios'] ?></td>
                                    <td>
                                        <?php if ((int)$servicio['activo'] === 1): ?>
                                            <span class="badge badge-active">Activo</span>
                                        <?php else: ?>
                                            <span class="badge badge-inactive">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars(formatearFechaServicio($servicio['created_at'])) ?></td>
                                    <td><?= htmlspecialchars(formatearFechaServicio($servicio['updated_at'])) ?></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>admin/servicios_editar.php?id=<?= (int)$servicio['id'] ?>" class="table-action">
                                            Editar
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>

        <?php include __DIR__ . '/../includes/footer.php'; ?>

    </div>
</div>

</body>
</html>