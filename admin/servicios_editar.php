<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();
requirePermiso($pdo, 'gestionar_servicios');

$errores = [];
$mensajeOk = '';

$servicioId = (int)($_GET['id'] ?? 0);

if ($servicioId <= 0) {
    header('Location: ' . BASE_URL . 'admin/servicios.php');
    exit;
}

function formatearFechaServicioEditar(?string $fecha): string
{
    if (!$fecha) {
        return 'Sin registro';
    }

    return date('d/m/Y H:i', strtotime($fecha));
}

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
    LIMIT 1
");

$stmtServicio->execute([
    'id' => $servicioId
]);

$servicio = $stmtServicio->fetch();

if (!$servicio) {
    header('Location: ' . BASE_URL . 'admin/servicios.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $activo = isset($_POST['activo']) ? 1 : 0;

    if ($nombre === '') {
        $errores[] = 'El nombre del servicio es obligatorio.';
    }

    if (empty($errores)) {
        $stmtExiste = $pdo->prepare("
            SELECT id
            FROM servicios
            WHERE nombre = :nombre
            AND id <> :id
            LIMIT 1
        ");

        $stmtExiste->execute([
            'nombre' => $nombre,
            'id' => $servicioId
        ]);

        if ($stmtExiste->fetch()) {
            $errores[] = 'Ya existe otro servicio con ese nombre.';
        }
    }

    if (empty($errores)) {
        try {
            $stmtUpdate = $pdo->prepare("
                UPDATE servicios
                SET 
                    nombre = :nombre,
                    descripcion = :descripcion,
                    activo = :activo
                WHERE id = :id
            ");

            $stmtUpdate->execute([
                'nombre' => $nombre,
                'descripcion' => $descripcion !== '' ? $descripcion : null,
                'activo' => $activo,
                'id' => $servicioId
            ]);

            $mensajeOk = 'Servicio actualizado correctamente.';

            $stmtServicio->execute([
                'id' => $servicioId
            ]);
            $servicio = $stmtServicio->fetch();
        } catch (Exception $e) {
            $errores[] = 'No se pudo actualizar el servicio.';
        }
    }
}

$valNombre = $_POST['nombre'] ?? $servicio['nombre'];
$valDescripcion = $_POST['descripcion'] ?? ($servicio['descripcion'] ?? '');
$valActivo = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? isset($_POST['activo'])
    : ((int)$servicio['activo'] === 1);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar servicio - ecomPruebas</title>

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
                    <h1>Editar servicio</h1>
                    <p>Modifica la información del servicio y su estado.</p>
                </div>

                <a href="<?= BASE_URL ?>admin/servicios.php" class="btn-secondary-link">
                    Volver al listado
                </a>
            </div>

            <?php if (!empty($errores)): ?>
                <div class="alert-error">
                    <?php foreach ($errores as $error): ?>
                        <div><?= htmlspecialchars($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($mensajeOk): ?>
                <div class="alert-success">
                    <?= htmlspecialchars($mensajeOk) ?>
                </div>
            <?php endif; ?>

            <section class="user-summary-card">
                <div>
                    <span class="summary-label">Servicio</span>
                    <strong><?= htmlspecialchars($servicio['nombre']) ?></strong>
                </div>

                <div>
                    <span class="summary-label">Creado</span>
                    <strong><?= htmlspecialchars(formatearFechaServicioEditar($servicio['created_at'])) ?></strong>
                </div>

                <div>
                    <span class="summary-label">Última modificación</span>
                    <strong><?= htmlspecialchars(formatearFechaServicioEditar($servicio['updated_at'])) ?></strong>
                </div>

                <div>
                    <span class="summary-label">Estado</span>
                    <strong><?= ((int)$servicio['activo'] === 1) ? 'Activo' : 'Inactivo' ?></strong>
                </div>
            </section>

            <section class="form-card">
                <form method="POST" action="servicios_editar.php?id=<?= (int)$servicioId ?>" class="admin-form">

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="nombre">Nombre del servicio</label>
                            <input
                                type="text"
                                id="nombre"
                                name="nombre"
                                value="<?= htmlspecialchars($valNombre) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="descripcion">Descripción</label>
                            <input
                                type="text"
                                id="descripcion"
                                name="descripcion"
                                value="<?= htmlspecialchars($valDescripcion) ?>"
                            >
                        </div>

                        <div class="form-group">
                            <label class="switch-label">Estado del servicio</label>

                            <label class="toggle-switch">
                                <input
                                    type="checkbox"
                                    name="activo"
                                    value="1"
                                    <?= $valActivo ? 'checked' : '' ?>
                                >
                                <span class="toggle-slider"></span>
                                <strong><?= $valActivo ? 'Activo' : 'Inactivo' ?></strong>
                            </label>
                        </div>
                    </div>

                    <div class="form-actions form-actions-between">
                        <a href="<?= BASE_URL ?>admin/servicios.php" class="btn-secondary-link">
                            Cancelar
                        </a>

                        <button type="submit" class="btn-primary">
                            Guardar cambios
                        </button>
                    </div>

                </form>
            </section>
        </main>

        <?php include __DIR__ . '/../includes/footer.php'; ?>

    </div>
</div>

<script>
    const activoCheckbox = document.querySelector('input[name="activo"]');
    const estadoTexto = document.querySelector('.toggle-switch strong');

    if (activoCheckbox && estadoTexto) {
        activoCheckbox.addEventListener('change', function () {
            estadoTexto.textContent = this.checked ? 'Activo' : 'Inactivo';
        });
    }
</script>

</body>
</html>