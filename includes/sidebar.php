<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/auth.php';

$currentPath = str_replace('\\', '/', $_SERVER['PHP_SELF']);

$rolUsuario = $_SESSION['usuario_rol'] ?? '';

$puedeGestionarUsuarios = usuarioTienePermiso($pdo, 'gestionar_usuarios');
$puedeGestionarServicios = usuarioTienePermiso($pdo, 'gestionar_servicios');
$puedeGestionarFormularios = usuarioTienePermiso($pdo, 'gestionar_formularios');
$puedeVerHistorico = usuarioTienePermiso($pdo, 'ver_historico_operaciones');
$puedeGestionarConfiguracion = usuarioTienePermiso($pdo, 'gestionar_configuracion');

function sidebarActive(string $currentPath, array $paths): string
{
    foreach ($paths as $path) {
        if (str_contains($currentPath, $path)) {
            return ' active';
        }
    }

    return '';
}

?>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-toggle-wrapper">
        <button class="sidebar-toggle" id="sidebarToggle" type="button" title="Contraer menú">
            ☰
        </button>
    </div>

    <?php
    $serviciosSidebar = [];

    try {
        if (isset($pdo, $_SESSION['usuario_id'])) {
            $esAdminSidebar = ($_SESSION['usuario_rol'] ?? '') === 'admin';

            if ($esAdminSidebar) {
                $stmtSidebarServicios = $pdo->query("
                SELECT 
                    id,
                    nombre,
                    descripcion
                FROM servicios
                WHERE activo = 1
                ORDER BY nombre ASC
            ");
            } else {
                $stmtSidebarServicios = $pdo->prepare("
                SELECT 
                    s.id,
                    s.nombre,
                    s.descripcion
                FROM servicios s
                INNER JOIN usuario_servicio us 
                    ON us.servicio_id = s.id
                WHERE us.usuario_id = :usuario_id
                  AND s.activo = 1
                ORDER BY s.nombre ASC
            ");

                $stmtSidebarServicios->execute([
                    'usuario_id' => $_SESSION['usuario_id']
                ]);
            }

            $serviciosSidebar = $stmtSidebarServicios->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $e) {
        $serviciosSidebar = [];
    }
    ?>

    <div class="sidebar-section">
        <p class="sidebar-title">Servicios</p>

        <?php if (empty($serviciosSidebar)): ?>
            <a href="<?= BASE_URL ?>dashboard.php" class="sidebar-link">
                <span class="sidebar-icon">🏠</span>
                <span class="sidebar-text">Inicio</span>
            </a>
        <?php else: ?>
            <?php foreach ($serviciosSidebar as $itemServicioSidebar): ?>
                <?php
                $nombreServicio = $itemServicioSidebar['nombre'] ?? '';
                $inicialServicio = mb_strtoupper(mb_substr($nombreServicio, 0, 1));
                $urlServicio = BASE_URL . 'servicios/ver.php?id=' . urlencode((string)$itemServicioSidebar['id']);

                $isActiveServicio = isset($_GET['id'])
                    && (string)$_GET['id'] === (string)$itemServicioSidebar['id']
                    && str_contains($_SERVER['REQUEST_URI'] ?? '', '/servicios/ver.php');
                ?>

                <a
                    href="<?= htmlspecialchars($urlServicio) ?>"
                    class="sidebar-link <?= $isActiveServicio ? 'active' : '' ?>"
                    data-tooltip="<?= htmlspecialchars($nombreServicio) ?>"
                    title="<?= htmlspecialchars($nombreServicio) ?>">
                    <span class="sidebar-icon"><?= htmlspecialchars($inicialServicio) ?></span>
                    <span class="sidebar-text"><?= htmlspecialchars($nombreServicio) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($puedeGestionarUsuarios || $puedeGestionarServicios || $puedeGestionarFormularios || $puedeGestionarConfiguracion): ?>
        <div class="sidebar-section">
            <p class="sidebar-title">Gestión</p>

            <?php if ($puedeGestionarUsuarios): ?>
                <a href="<?= BASE_URL ?>admin/usuarios.php" data-tooltip="Usuarios" class="sidebar-link<?= sidebarActive($currentPath, ['/admin/usuarios.php', '/admin/usuarios_crear.php', '/admin/usuarios_editar.php']) ?>">
                    <span class="sidebar-icon">👥</span>
                    <span class="sidebar-text">Usuarios</span>
                </a>
            <?php endif; ?>

            <?php if ($puedeGestionarServicios): ?>
                <a href="<?= BASE_URL ?>admin/servicios.php" data-tooltip="Servicios" class="sidebar-link<?= sidebarActive($currentPath, ['/admin/servicios.php', '/admin/servicios_crear.php', '/admin/servicios_editar.php']) ?>">
                    <span class="sidebar-icon">🗂</span>
                    <span class="sidebar-text">Servicios</span>
                </a>
            <?php endif; ?>

            <?php if ($puedeGestionarFormularios): ?>
                <a href="<?= BASE_URL ?>admin/formularios.php" data-tooltip="Formularios" class="sidebar-link<?= sidebarActive($currentPath, ['/admin/formularios.php', '/admin/formularios_crear.php', '/admin/formularios_editar.php']) ?>">
                    <span class="sidebar-icon">🧪</span>
                    <span class="sidebar-text">Formularios</span>
                </a>
            <?php endif; ?>

            <?php if ($puedeGestionarConfiguracion): ?>
                <a href="<?= BASE_URL ?>admin/configuracion_comercios.php" data-tooltip="Configuración" class="sidebar-link<?= sidebarActive($currentPath, ['/admin/configuracion_comercios.php', '/admin/configuracion_comercio_crear.php']) ?>">
                    <span class="sidebar-icon">⚙️</span>
                    <span class="sidebar-text">Configuración</span>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</aside>