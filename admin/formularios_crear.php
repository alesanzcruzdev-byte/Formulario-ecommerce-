<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();
requirePermiso($pdo, 'gestionar_formularios');

$errores = [];
$mensajeOk = '';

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
        $errores[] = 'La ruta debe ser relativa. Ejemplo: formularios/Redsys/redireccion.php';
    }

    if (empty($errores)) {
        $stmtExiste = $pdo->prepare("
            SELECT id
            FROM formularios
            WHERE ruta = :ruta
            LIMIT 1
        ");

        $stmtExiste->execute([
            'ruta' => $ruta
        ]);

        if ($stmtExiste->fetch()) {
            $errores[] = 'Ya existe un formulario registrado con esa ruta.';
        }
    }

    if (empty($errores)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO formularios (
                    servicio_id,
                    nombre,
                    descripcion,
                    ruta,
                    activo,
                    orden
                ) VALUES (
                    :servicio_id,
                    :nombre,
                    :descripcion,
                    :ruta,
                    :activo,
                    :orden
                )
            ");

            $stmt->execute([
                'servicio_id' => $servicioId,
                'nombre' => $nombre,
                'descripcion' => $descripcion !== '' ? $descripcion : null,
                'ruta' => $ruta,
                'activo' => $activo,
                'orden' => $orden
            ]);

            $mensajeOk = 'Formulario creado correctamente.';
            $_POST = [];
        } catch (Exception $e) {
            $errores[] = 'No se pudo crear el formulario.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Crear formulario - ecomPruebas</title>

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
                    <h1>Crear formulario</h1>
                    <p>Registra un formulario desarrollado en código y asígnalo a un servicio.</p>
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

            <section class="form-card">
                <form method="POST" action="formularios_crear.php" class="admin-form">

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="servicio_id">Servicio</label>
                            <select id="servicio_id" name="servicio_id" required>
                                <option value="">Selecciona un servicio</option>
                                <?php foreach ($servicios as $servicio): ?>
                                    <option
                                        value="<?= (int)$servicio['id'] ?>"
                                        <?= ((int)($_POST['servicio_id'] ?? 0) === (int)$servicio['id']) ? 'selected' : '' ?>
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
                                value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>"
                                placeholder="Ejemplo: Redsys Redirección"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="ruta">Ruta del archivo PHP</label>
                            <input
                                type="text"
                                id="ruta"
                                name="ruta"
                                value="<?= htmlspecialchars($_POST['ruta'] ?? '') ?>"
                                placeholder="formularios/Redsys/redireccion.php"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="orden">Orden</label>
                            <input
                                type="number"
                                id="orden"
                                name="orden"
                                value="<?= htmlspecialchars($_POST['orden'] ?? '0') ?>"
                            >
                        </div>

                        <div class="form-group form-group-full">
                            <label for="descripcion">Descripción</label>
                            <input
                                type="text"
                                id="descripcion"
                                name="descripcion"
                                value="<?= htmlspecialchars($_POST['descripcion'] ?? '') ?>"
                                placeholder="Breve descripción del uso del formulario"
                            >
                        </div>

                        <div class="form-group">
                            <label class="switch-label">Estado del formulario</label>

                            <label class="toggle-switch">
                                <input
                                    type="checkbox"
                                    name="activo"
                                    value="1"
                                    <?= isset($_POST['activo']) || $_SERVER['REQUEST_METHOD'] !== 'POST' ? 'checked' : '' ?>
                                >
                                <span class="toggle-slider"></span>
                                <strong>Activo</strong>
                            </label>
                        </div>
                    </div>

                    <div class="form-help-box">
                        <strong>Importante:</strong>
                        Esta pantalla solo registra el formulario en el catálogo. El archivo PHP indicado en la ruta debe existir en el proyecto para que el usuario pueda abrirlo.
                    </div>

                    <div class="form-actions form-actions-between">
                        <a href="<?= BASE_URL ?>admin/formularios.php" class="btn-secondary-link">
                            Cancelar
                        </a>

                        <button type="submit" class="btn-primary">
                            Crear formulario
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