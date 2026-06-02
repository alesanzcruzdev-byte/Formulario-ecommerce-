<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();
requirePermiso($pdo, 'gestionar_configuracion');

$errores = [];
$mensajeOk = '';

function normalizarCodigoPlantilla(string $texto): string
{
    $texto = strtolower(trim($texto));
    $texto = iconv('UTF-8', 'ASCII//TRANSLIT', $texto);
    $texto = preg_replace('/[^a-z0-9]+/', '_', $texto);
    $texto = trim($texto, '_');

    return $texto ?: 'plantilla_' . time();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = trim($_POST['codigo'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $entorno = trim($_POST['entorno'] ?? 'SIS-T');
    $merchantCode = trim($_POST['merchant_code'] ?? '');
    $terminal = trim($_POST['terminal'] ?? '');
    $secretKey = trim($_POST['secret_key'] ?? '');
    $orden = (int)($_POST['orden'] ?? 0);
    $activo = isset($_POST['activo']) ? 1 : 0;

    if ($nombre === '') {
        $errores[] = 'El nombre visible es obligatorio.';
    }

    if ($codigo === '') {
        $codigo = normalizarCodigoPlantilla($nombre);
    } else {
        $codigo = normalizarCodigoPlantilla($codigo);
    }

    if (!in_array($entorno, ['SIS-T', 'SIS-I', 'SIS'], true)) {
        $errores[] = 'El entorno seleccionado no es válido.';
    }

    if ($merchantCode === '') {
        $errores[] = 'El número de comercio / FUC es obligatorio.';
    }

    if ($terminal === '') {
        $errores[] = 'El terminal es obligatorio.';
    }

    if (empty($errores)) {
        $stmtExiste = $pdo->prepare("
            SELECT id
            FROM plantillas_comercio
            WHERE codigo = :codigo
            LIMIT 1
        ");

        $stmtExiste->execute([
            'codigo' => $codigo
        ]);

        if ($stmtExiste->fetch()) {
            $errores[] = 'Ya existe una plantilla con ese código interno.';
        }
    }

    if (empty($errores)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO plantillas_comercio (
                    codigo,
                    nombre,
                    descripcion,
                    entorno,
                    merchant_code,
                    terminal,
                    secret_key,
                    activo,
                    orden
                ) VALUES (
                    :codigo,
                    :nombre,
                    :descripcion,
                    :entorno,
                    :merchant_code,
                    :terminal,
                    :secret_key,
                    :activo,
                    :orden
                )
            ");

            $stmt->execute([
                'codigo' => $codigo,
                'nombre' => $nombre,
                'descripcion' => $descripcion !== '' ? $descripcion : null,
                'entorno' => $entorno,
                'merchant_code' => $merchantCode,
                'terminal' => $terminal,
                'secret_key' => $secretKey,
                'activo' => $activo,
                'orden' => $orden
            ]);

            header('Location: ' . BASE_URL . 'admin/configuracion_comercios.php');
            exit;
        } catch (Throwable $e) {
            $errores[] = 'No se pudo crear la plantilla de comercio.';
        }
    }
}

$valCodigo = $_POST['codigo'] ?? '';
$valNombre = $_POST['nombre'] ?? '';
$valDescripcion = $_POST['descripcion'] ?? '';
$valEntorno = $_POST['entorno'] ?? 'SIS-T';
$valMerchantCode = $_POST['merchant_code'] ?? '';
$valTerminal = $_POST['terminal'] ?? '';
$valSecretKey = $_POST['secret_key'] ?? '';
$valOrden = $_POST['orden'] ?? '0';
$valActivo = $_SERVER['REQUEST_METHOD'] === 'POST' ? isset($_POST['activo']) : true;

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Crear plantilla de comercio - ecomPruebas</title>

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
                        <h1>Crear plantilla de comercio</h1>
                        <p>Alta de una nueva plantilla para cargar automáticamente FUC, terminal y contraseña en los formularios Redsys.</p>
                    </div>

                    <a href="<?= BASE_URL ?>admin/configuracion_comercios.php" class="btn-secondary-link">
                        Volver a configuración
                    </a>
                </div>

                <?php if (!empty($errores)): ?>
                    <div class="alert-error">
                        <?php foreach ($errores as $error): ?>
                            <div><?= htmlspecialchars($error) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <section class="form-card config-commerce-card">
                    <form method="POST" action="configuracion_comercio_crear.php" class="admin-form">

                        <div class="config-commerce-header">
                            <div>
                                <h2>Nueva plantilla</h2>
                                <p>El código interno se usará en el formulario para identificar la plantilla.</p>
                            </div>

                            <label class="toggle-switch">
                                <input
                                    type="checkbox"
                                    name="activo"
                                    value="1"
                                    <?= $valActivo ? 'checked' : '' ?>>
                                <span class="toggle-slider"></span>
                                <strong><?= $valActivo ? 'Activo' : 'Inactivo' ?></strong>
                            </label>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nombre">Nombre visible</label>
                                <input
                                    id="nombre"
                                    type="text"
                                    name="nombre"
                                    value="<?= htmlspecialchars($valNombre) ?>"
                                    placeholder="Ej. Comercio Demo Pruebas"
                                    required>
                            </div>

                            <div class="form-group">
                                <label for="codigo">Código interno</label>
                                <input
                                    id="codigo"
                                    type="text"
                                    name="codigo"
                                    value="<?= htmlspecialchars($valCodigo) ?>"
                                    placeholder="Ej. comercio_demo_test">
                                <small class="field-hint">
                                    Si lo dejas vacío se generará a partir del nombre. No uses espacios ni caracteres especiales.
                                </small>
                            </div>

                            <div class="form-group">
                                <label for="entorno">Entorno</label>
                                <select id="entorno" name="entorno">
                                    <option value="SIS-T" <?= $valEntorno === 'SIS-T' ? 'selected' : '' ?>>SIS-T / Pruebas</option>
                                    <option value="SIS-I" <?= $valEntorno === 'SIS-I' ? 'selected' : '' ?>>SIS-I / Integración</option>
                                    <option value="SIS" <?= $valEntorno === 'SIS' ? 'selected' : '' ?>>SIS / Real</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="merchant_code">Número comercio / FUC</label>
                                <input
                                    id="merchant_code"
                                    type="text"
                                    name="merchant_code"
                                    value="<?= htmlspecialchars($valMerchantCode) ?>"
                                    required>
                            </div>

                            <div class="form-group">
                                <label for="terminal">Terminal</label>
                                <input
                                    id="terminal"
                                    type="text"
                                    name="terminal"
                                    value="<?= htmlspecialchars($valTerminal) ?>"
                                    required>
                            </div>

                            <div class="form-group">
                                <label for="secret_key">Contraseña comercio</label>

                                <div class="password-input-wrap">
                                    <input
                                        id="secret_key"
                                        type="password"
                                        name="secret_key"
                                        value="<?= htmlspecialchars($valSecretKey) ?>"
                                        autocomplete="off">

                                    <button type="button" class="password-toggle-btn" title="Ver contraseña">
                                        👁
                                    </button>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="orden">Orden</label>
                                <input
                                    id="orden"
                                    type="number"
                                    name="orden"
                                    value="<?= htmlspecialchars((string)$valOrden) ?>">
                            </div>

                            <div class="form-group form-group-full">
                                <label for="descripcion">Descripción</label>
                                <input
                                    id="descripcion"
                                    type="text"
                                    name="descripcion"
                                    value="<?= htmlspecialchars($valDescripcion) ?>"
                                    placeholder="Descripción interna de la plantilla">
                            </div>
                        </div>

                        <div class="form-help-box">
                            <strong>Importante:</strong>
                            esta plantilla aparecerá automáticamente en el selector de plantillas del formulario Redsys si está activa.
                        </div>

                        <div class="form-actions form-actions-between">
                            <a href="<?= BASE_URL ?>admin/configuracion_comercios.php" class="btn-secondary-link">
                                Cancelar
                            </a>

                            <button type="submit" class="btn-primary">
                                Crear plantilla
                            </button>
                        </div>

                    </form>
                </section>

            </main>

            <?php include __DIR__ . '/../includes/footer.php'; ?>

        </div>
    </div>

    <script>
        document.querySelectorAll('.toggle-switch').forEach(function(switchEl) {
            const checkbox = switchEl.querySelector('input[type="checkbox"]');
            const text = switchEl.querySelector('strong');

            if (!checkbox || !text) {
                return;
            }

            checkbox.addEventListener('change', function() {
                text.textContent = checkbox.checked ? 'Activo' : 'Inactivo';
            });
        });

        document.querySelectorAll('.password-toggle-btn').forEach(function(button) {
            button.addEventListener('click', function() {
                const wrap = button.closest('.password-input-wrap');

                if (!wrap) {
                    return;
                }

                const input = wrap.querySelector('input');

                if (!input) {
                    return;
                }

                const isPassword = input.type === 'password';

                input.type = isPassword ? 'text' : 'password';
                button.textContent = isPassword ? '🙈' : '👁';
                button.title = isPassword ? 'Ocultar contraseña' : 'Ver contraseña';
            });
        });
    </script>

</body>

</html>