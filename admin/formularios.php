<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();
requirePermiso($pdo, 'gestionar_formularios');

$stmt = $pdo->query("
    SELECT 
        f.id,
        f.nombre,
        f.descripcion,
        f.ruta,
        f.activo,
        f.orden,
        f.created_at,
        f.updated_at,
        s.nombre AS servicio
    FROM formularios f
    INNER JOIN servicios s ON s.id = f.servicio_id
    ORDER BY s.nombre ASC, f.orden ASC, f.nombre ASC
");

$formularios = $stmt->fetchAll();

function formatearFechaFormulario(?string $fecha): string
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
    <title>Formularios - ecomPruebas</title>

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
                    <h1>Formularios</h1>
                    <p>Catálogo de formularios disponibles y asociación con servicios.</p>
                </div>

                <a href="<?= BASE_URL ?>admin/formularios_crear.php" class="btn-primary-link">
                    Crear formulario
                </a>
            </div>

            <section class="table-card">
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Formulario</th>
                                <th>Servicio</th>
                                <th>Ruta</th>
                                <th>Orden</th>
                                <th>Estado</th>
                                <th>Última modificación</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($formularios)): ?>
                                <tr>
                                    <td colspan="7" class="table-empty">
                                        No hay formularios creados.
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($formularios as $formulario): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($formulario['nombre']) ?></strong>
                                        <?php if (!empty($formulario['descripcion'])): ?>
                                            <br>
                                            <small><?= htmlspecialchars($formulario['descripcion']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-role">
                                            <?= htmlspecialchars($formulario['servicio']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <code class="table-code"><?= htmlspecialchars($formulario['ruta']) ?></code>
                                    </td>
                                    <td><?= (int)$formulario['orden'] ?></td>
                                    <td>
                                        <?php if ((int)$formulario['activo'] === 1): ?>
                                            <span class="badge badge-active">Activo</span>
                                        <?php else: ?>
                                            <span class="badge badge-inactive">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars(formatearFechaFormulario($formulario['updated_at'])) ?></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>admin/formularios_editar.php?id=<?= (int)$formulario['id'] ?>" class="table-action">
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