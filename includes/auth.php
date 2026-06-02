<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

require_once __DIR__ . '/../config/app.php';

function requireLogin(): void
{
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }

    $currentPath = str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? '');

    if (
        isset($_SESSION['password_must_change']) &&
        (int)$_SESSION['password_must_change'] === 1 &&
        !str_ends_with($currentPath, '/cambiar_password.php') &&
        !str_ends_with($currentPath, '/logout.php')
    ) {
        header('Location: ' . BASE_URL . 'cambiar_password.php');
        exit;
    }
}

function obtenerPermisosUsuario(PDO $pdo, int $usuarioId): array
{
    $stmt = $pdo->prepare("
        SELECT DISTINCT p.codigo
        FROM usuarios u
        INNER JOIN rol_permiso rp ON rp.rol_id = u.rol_id
        INNER JOIN permisos p ON p.id = rp.permiso_id
        WHERE u.id = :usuario_id_rol

        UNION

        SELECT DISTINCT p.codigo
        FROM usuario_permiso up
        INNER JOIN permisos p ON p.id = up.permiso_id
        WHERE up.usuario_id = :usuario_id_extra
    ");

    $stmt->execute([
        'usuario_id_rol' => $usuarioId,
        'usuario_id_extra' => $usuarioId
    ]);

    return array_column($stmt->fetchAll(), 'codigo');
}

function usuarioTienePermiso(PDO $pdo, string $permiso): bool
{
    if (!isset($_SESSION['usuario_id'])) {
        return false;
    }

    if (($_SESSION['usuario_rol'] ?? '') === 'admin') {
        return true;
    }

    $permisos = obtenerPermisosUsuario($pdo, (int) $_SESSION['usuario_id']);

    return in_array($permiso, $permisos, true);
}

function requirePermiso(PDO $pdo, string $permiso): void
{
    if (!usuarioTienePermiso($pdo, $permiso)) {
        http_response_code(403);
        echo 'No tienes permisos para acceder a esta página.';
        exit;
    }
}

function obtenerRutaActualRelativa(): string
{
    $currentPath = str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? '');

    $basePath = parse_url(BASE_URL, PHP_URL_PATH);
    $basePath = rtrim($basePath, '/');

    if ($basePath !== '' && str_starts_with($currentPath, $basePath)) {
        $currentPath = substr($currentPath, strlen($basePath));
    }

    return ltrim($currentPath, '/');
}

function usuarioPuedeAccederFormulario(PDO $pdo, int $usuarioId, string $rutaFormulario): bool
{
    $stmt = $pdo->prepare("
        SELECT 
            f.id,
            f.servicio_id,
            f.activo AS formulario_activo,
            s.activo AS servicio_activo
        FROM formularios f
        INNER JOIN servicios s ON s.id = f.servicio_id
        WHERE f.ruta = :ruta
        LIMIT 1
    ");

    $stmt->execute([
        'ruta' => $rutaFormulario
    ]);

    $formulario = $stmt->fetch();

    if (!$formulario) {
        return false;
    }

    if ((int)$formulario['formulario_activo'] !== 1) {
        return false;
    }

    if ((int)$formulario['servicio_activo'] !== 1) {
        return false;
    }

    if (($_SESSION['usuario_rol'] ?? '') === 'admin') {
        return true;
    }

    $stmtAcceso = $pdo->prepare("
        SELECT id
        FROM usuario_servicio
        WHERE usuario_id = :usuario_id
        AND servicio_id = :servicio_id
        LIMIT 1
    ");

    $stmtAcceso->execute([
        'usuario_id' => $usuarioId,
        'servicio_id' => (int)$formulario['servicio_id']
    ]);

    return (bool)$stmtAcceso->fetch();
}

function requireAccesoFormulario(PDO $pdo, ?string $rutaFormulario = null): void
{
    requireLogin();

    $usuarioId = (int)($_SESSION['usuario_id'] ?? 0);

    if ($usuarioId <= 0) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }

    if ($rutaFormulario === null) {
        $rutaFormulario = obtenerRutaActualRelativa();
    }

    if (!usuarioPuedeAccederFormulario($pdo, $usuarioId, $rutaFormulario)) {
        http_response_code(403);

        echo '
            <!DOCTYPE html>
            <html lang="es">
            <head>
                <meta charset="UTF-8">
                <title>Acceso denegado - ecomPruebas</title>
                <link rel="stylesheet" href="' . BASE_URL . 'css/estilos.css">
            </head>
            <body>
                <main class="main-content">
                    <section class="empty-state">
                        <h2>Acceso denegado</h2>
                        <p>No tienes permiso para acceder a este formulario o el formulario no está activo.</p>
                        <br>
                        <a href="' . BASE_URL . 'dashboard.php" class="btn-secondary-link">Volver al dashboard</a>
                    </section>
                </main>
            </body>
            </html>
        ';

        exit;
    }
}
