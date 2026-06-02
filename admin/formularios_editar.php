<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();
requirePermiso($pdo, 'gestionar_formularios');

$errores = [];
$mensajeOk = '';

$formularioId = (int)($_GET['id'] ?? 0);

if ($formularioId <= 0) {
    header('Location: ' . BASE_URL . 'admin/formularios.php');
    exit;
}

function formatearFechaFormularioEditar(?string $fecha): string
{
    if (!$fecha) {
        return 'Sin registro';
    }

    return date('d/m/Y H:i', strtotime($fecha));
}

$stmtFormulario = $pdo->prepare("
    SELECT 
        f.id,
        f.servicio_id,
        f.nombre,
        f.descripcion,
        f.ruta,
        f.activo,
        f.orden,
        f.created_at,
        f.updated_at,
        s.nombre AS servicio_nombre
    FROM formularios f
    INNER JOIN servicios s ON s.id = f.servicio_id
    WHERE f.id = :id
    LIMIT 1
");

$stmtFormulario->execute([
    'id' => $formularioId
]);

$formulario = $stmtFormulario->fetch();

if (!$formulario) {
    header('Location: ' . BASE_URL . 'admin/formularios.php');
    exit;
}

$stmtServicios = $pdo->query("
    SELECT id, nombre
    FROM servicios
    WHERE activo = 1
    ORDER BY nombre ASC
");
$servicios = $stmtServicios->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $servicioId = (int)($_POST['servicio_id'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $ruta = trim($_POST['ruta'] ?? '');
    $orden = (int)($_POST['orden'] ?? 0);
    $activo = isset($_POST['activo']) ? 1 : 0;

    if ($servicioId <= 0) {
        $errores[] = 'Debes seleccionar un servicio.';
    }

    if ($nombre === '') {
        $errores[] = 'El nombre del formulario es obligatorio.';
    }

    if ($ruta === '') {
        $errores[] = 'La ruta del formulario es obligatoria.';
    } elseif (!str_ends_with($ruta, '.php')) {
        $errores[] = 'La ruta debe apuntar a un archivo PHP.';
    }

    if ($ruta !== '' && str_starts_with($ruta, '/')) {
        $errores[] = 'La ruta debe ser relativa. Ejemplo: formularios//redireccion.php';
    }

    if (empty($errores)) {
        $stmtExiste = $pdo->prepare("
            SELECT id
            FROM formularios
            WHERE ruta = :ruta
            AND id <> :id
            LIMIT 1
        ");

        $stmtExiste->execute([
            'ruta' => $ruta,
            'id' => $formularioId
        ]);

        if ($stmtExiste->fetch()) {
            $errores[] = 'Ya existe otro formulario registrado con esa ruta.';
        }
    }

    if (empty($errores)) {
        try {
            $stmtUpdate = $pdo->prepare("
                UPDATE formularios
                SET 
                    servicio_id = :servicio_id,
                    nombre = :nombre,
                    descripcion = :descripcion,
                    ruta = :ruta,
                    activo = :activo,
                    orden = :orden
                WHERE id = :id
            ");

            $stmtUpdate->execute([
                'servicio_id' => $servicioId,
                'nombre' => $nombre,
                'descripcion' => $descripcion !== '' ? $descripcion : null,
                'ruta' => $ruta,
                'activo' => $activo,
                'orden' => $orden,
                'id' => $formularioId
            ]);

            $mensajeOk = 'Formulario actualizado correctamente.';

            $stmtFormulario->execute([
                'id' => $formularioId
            ]);
            $formulario = $stmtFormulario->fetch();
        } catch (Exception $e) {
            $errores[] = 'No se pudo actualizar el formulario.';
        }
    }
}

$valServicioId = (int)($_POST['servicio_id'] ?? $formulario['servicio_id']);
$valNombre = $_POST['nombre'] ?? $formulario['nombre'];
$valDescripcion = $_POST['descripcion'] ?? ($formulario['descripcion'] ?? '');
$valRuta = $_POST['ruta'] ?? $formulario['ruta'];
$valOrden = $_POST['orden'] ?? $formulario['orden'];
$valActivo = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? isset($_POST['activo'])
    : ((int)$formulario['activo'] === 1);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar formulario - ecomPruebas</title>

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
                    <h1>Editar formulario</h1>
                    <p>Modifica el registro del formulario y su asociación con servicios.</p>
                </div>

                <a href="<?= BASE_URL ?>admin/formularios.php" class="btn-secondary-link">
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
                    <span class="summary-label">Formulario</span>
                    <strong><?= htmlspecialchars($formulario['nombre']) ?></strong>
                </div>

                <div>
                    <span class="summary-label">Servicio</span>
                    <strong><?= htmlspecialchars($formulario['servicio_nombre']) ?></strong>
                </div>

                <div>
                    <span class="summary-label">Creado</span>
                    <strong><?= htmlspecialchars(formatearFechaFormularioEditar($formulario['created_at'])) ?></strong>
                </div>

                <div>
                    <span class="summary-label">Última modificación</span>
                    <strong><?= htmlspecialchars(formatearFechaFormularioEditar($formulario['updated_at'])) ?></strong>
                </div>
            </section>

            <section class="form-card">
                <form method="POST" action="formularios_editar.php?id=<?= (int)$formularioId ?>" class="admin-form">

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="servicio_id">Servicio</label>
                            <select id="servicio_id" name="servicio_id" required>
                                <option value="">Selecciona un servicio</option>
                                <?php foreach ($servicios as $servicio): ?>
                                    <option
                                        value="<?= (int)$servicio['id'] ?>"
                                        <?= ($valServicioId === (int)$servicio['id']) ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($servicio['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="nombre">Nombre del formulario</label>
                            <input
                                type="text"
                                id="nombre"
                                name="nombre"
                                value="<?= htmlspecialchars($valNombre) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="ruta">Ruta del archivo PHP</label>
                            <input
                                type="text"
                                id="ruta"
                                name="ruta"
                                value="<?= htmlspecialchars($valRuta) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="orden">Orden</label>
                            <input
                                type="number"
                                id="orden"
                                name="orden"
                                value="<?= htmlspecialchars((string)$valOrden) ?>"
                            >
                        </div>

                        <div class="form-group form-group-full">
                            <label for="descripcion">Descripción</label>
                            <input
                                type="text"
                                id="descripcion"
                                name="descripcion"
                                value="<?= htmlspecialchars($valDescripcion) ?>"
                            >
                        </div>

                        <div class="form-group">
                            <label class="switch-label">Estado del formulario</label>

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

                    <div class="form-help-box">
                        <strong>Nota:</strong>
                        Si cambias la ruta, asegúrate de que el archivo exista dentro del proyecto.
                    </div>

                    <div class="form-actions form-actions-between">
                        <a href="<?= BASE_URL ?>admin/formularios.php" class="btn-secondary-link">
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