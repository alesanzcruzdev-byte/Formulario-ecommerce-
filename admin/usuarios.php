<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();
requirePermiso($pdo, 'gestionar_usuarios');

$stmt = $pdo->query("
    SELECT 
        u.id,
        u.nombre,
        u.email,
        u.activo,
        u.password_must_change,
        u.ultimo_login,
        u.created_at,
        u.updated_at,
        r.nombre AS rol,
        GROUP_CONCAT(s.nombre ORDER BY s.nombre SEPARATOR ', ') AS servicios
    FROM usuarios u
    INNER JOIN roles r ON r.id = u.rol_id
    LEFT JOIN usuario_servicio us ON us.usuario_id = u.id
    LEFT JOIN servicios s ON s.id = us.servicio_id
    GROUP BY 
        u.id,
        u.nombre,
        u.email,
        u.activo,
        u.ultimo_login,
        u.password_must_change,
        u.created_at,
        u.updated_at,
        r.nombre
    ORDER BY u.nombre ASC
");

$usuarios = $stmt->fetchAll();

function formatearFecha(?string $fecha): string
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
    <title>Usuarios - ecomPruebas</title>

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
                        <h1>Usuarios</h1>
                        <p>Listado de usuarios creados, roles, servicios asignados y última conexión.</p>
                    </div>

                    <a href="<?= BASE_URL ?>admin/usuarios_crear.php" class="btn-primary-link">
                        Crear usuario
                    </a>
                </div>

                <section class="table-card">
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Rol</th>
                                    <th>Servicios</th>
                                    <th>Estado</th>
                                    <th>Contraseña</th>
                                    <th>Última conexión</th>
                                    <th>Última modificación</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($usuarios)): ?>
                                    <tr>
                                        <td colspan="9" class="table-empty">
                                            No hay usuarios creados.
                                        </td>
                                    </tr>
                                <?php endif; ?>

                                <?php foreach ($usuarios as $usuario): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($usuario['nombre']) ?></strong>
                                        </td>
                                        <td><?= htmlspecialchars($usuario['email']) ?></td>
                                        <td>
                                            <span class="badge badge-role">
                                                <?= htmlspecialchars($usuario['rol']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($usuario['servicios'] ?? 'Sin servicios') ?>
                                        </td>
                                        <td>
                                            <?php if ((int)$usuario['activo'] === 1): ?>
                                                <span class="badge badge-active">Activo</span>
                                            <?php else: ?>
                                                <span class="badge badge-inactive">Inactivo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ((int)$usuario['password_must_change'] === 1): ?>
                                                <span class="badge badge-warning">Pendiente</span>
                                            <?php else: ?>
                                                <span class="badge badge-active">OK</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars(formatearFecha($usuario['ultimo_login'])) ?></td>
                                        <td><?= htmlspecialchars(formatearFecha($usuario['updated_at'])) ?></td>
                                        <td>
                                            <a href="<?= BASE_URL ?>admin/usuarios_editar.php?id=<?= (int)$usuario['id'] ?>" class="table-action">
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