<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();
requirePermiso($pdo, 'gestionar_configuracion');

$errores = [];
$mensajeOk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plantillas = $_POST['plantillas'] ?? [];

    try {
        $pdo->beginTransaction();

        $stmtUpdate = $pdo->prepare("
            UPDATE plantillas_comercio
            SET 
                nombre = :nombre,
                descripcion = :descripcion,
                entorno = :entorno,
                merchant_code = :merchant_code,
                terminal = :terminal,
                secret_key = :secret_key,
                activo = :activo,
                orden = :orden
            WHERE id = :id
        ");

        foreach ($plantillas as $id => $data) {
            $id = (int)$id;

            $nombre = trim($data['nombre'] ?? '');
            $descripcion = trim($data['descripcion'] ?? '');
            $entorno = trim($data['entorno'] ?? 'SIS-T');
            $merchantCode = trim($data['merchant_code'] ?? '');
            $terminal = trim($data['terminal'] ?? '');
            $secretKey = trim($data['secret_key'] ?? '');
            $activo = isset($data['activo']) ? 1 : 0;
            $orden = (int)($data['orden'] ?? 0);

            if ($nombre === '') {
                throw new RuntimeException('El nombre de una plantilla no puede estar vacío.');
            }

            $stmtUpdate->execute([
                'nombre' => $nombre,
                'descripcion' => $descripcion !== '' ? $descripcion : null,
                'entorno' => $entorno,
                'merchant_code' => $merchantCode,
                'terminal' => $terminal,
                'secret_key' => $secretKey,
                'activo' => $activo,
                'orden' => $orden,
                'id' => $id
            ]);
        }

        $pdo->commit();

        $mensajeOk = 'Configuración de comercios actualizada correctamente.';
    } catch (Throwable $e) {
        $pdo->rollBack();
        $errores[] = $e->getMessage();
    }
}

$stmt = $pdo->query("
    SELECT 
        id,
        codigo,
        nombre,
        descripcion,
        entorno,
        merchant_code,
        terminal,
        secret_key,
        activo,
        orden,
        updated_at
    FROM plantillas_comercio
    ORDER BY orden ASC, nombre ASC
");

$plantillas = $stmt->fetchAll();

function fechaConfig(?string $fecha): string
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
    <title>Configurar comercios - ecomPruebas</title>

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
                        <h1>Configurar comercios</h1>
                        <p>Define los datos que se cargarán automáticamente al seleccionar una plantilla en los formularios Redsys.</p>
                    </div>

                    <div class="page-actions">
                        <a href="<?= BASE_URL ?>admin/configuracion_comercio_crear.php" class="btn-primary-link">
                            Crear plantilla
                        </a>

                        <a href="<?= BASE_URL ?>dashboard.php" class="btn-secondary-link">
                            Volver al dashboard
                        </a>
                    </div>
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

                <form method="POST" action="configuracion_comercios.php" class="config-commerce-form">

                    <?php foreach ($plantillas as $plantilla): ?>
                        <section class="form-card config-commerce-card">
                            <div class="config-commerce-header">
                                <div>
                                    <h2><?= htmlspecialchars($plantilla['nombre']) ?></h2>
                                    <p>
                                        Código interno:
                                        <code><?= htmlspecialchars($plantilla['codigo']) ?></code>
                                        · Última modificación:
                                        <?= htmlspecialchars(fechaConfig($plantilla['updated_at'])) ?>
                                    </p>
                                </div>

                                <label class="toggle-switch">
                                    <input
                                        type="checkbox"
                                        name="plantillas[<?= (int)$plantilla['id'] ?>][activo]"
                                        value="1"
                                        <?= ((int)$plantilla['activo'] === 1) ? 'checked' : '' ?>>
                                    <span class="toggle-slider"></span>
                                    <strong><?= ((int)$plantilla['activo'] === 1) ? 'Activo' : 'Inactivo' ?></strong>
                                </label>
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Nombre visible</label>
                                    <input
                                        type="text"
                                        name="plantillas[<?= (int)$plantilla['id'] ?>][nombre]"
                                        value="<?= htmlspecialchars($plantilla['nombre']) ?>"
                                        required>
                                </div>

                                <div class="form-group">
                                    <label>Entorno</label>
                                    <select name="plantillas[<?= (int)$plantilla['id'] ?>][entorno]">
                                        <option value="SIS-T" <?= $plantilla['entorno'] === 'SIS-T' ? 'selected' : '' ?>>SIS-T / Pruebas</option>
                                        <option value="SIS-I" <?= $plantilla['entorno'] === 'SIS-I' ? 'selected' : '' ?>>SIS-I / Integración</option>
                                        <option value="SIS" <?= $plantilla['entorno'] === 'SIS' ? 'selected' : '' ?>>SIS / Real</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Número comercio / FUC</label>
                                    <input
                                        type="text"
                                        name="plantillas[<?= (int)$plantilla['id'] ?>][merchant_code]"
                                        value="<?= htmlspecialchars($plantilla['merchant_code']) ?>">
                                </div>

                                <div class="form-group">
                                    <label>Terminal</label>
                                    <input
                                        type="text"
                                        name="plantillas[<?= (int)$plantilla['id'] ?>][terminal]"
                                        value="<?= htmlspecialchars($plantilla['terminal']) ?>">
                                </div>

                                <div class="form-group">
                                    <label>Contraseña comercio</label>

                                    <div class="password-input-wrap">
                                        <input
                                            type="password"
                                            name="plantillas[<?= (int)$plantilla['id'] ?>][secret_key]"
                                            value="<?= htmlspecialchars($plantilla['secret_key']) ?>"
                                            autocomplete="off">

                                        <button type="button" class="password-toggle-btn" title="Ver contraseña">
                                            👁
                                        </button>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Orden</label>
                                    <input
                                        type="number"
                                        name="plantillas[<?= (int)$plantilla['id'] ?>][orden]"
                                        value="<?= (int)$plantilla['orden'] ?>">
                                </div>

                                <div class="form-group form-group-full">
                                    <label>Descripción</label>
                                    <input
                                        type="text"
                                        name="plantillas[<?= (int)$plantilla['id'] ?>][descripcion]"
                                        value="<?= htmlspecialchars($plantilla['descripcion'] ?? '') ?>">
                                </div>
                            </div>
                        </section>
                    <?php endforeach; ?>

                    <div class="form-actions form-actions-between config-commerce-actions">
                        <a href="<?= BASE_URL ?>dashboard.php" class="btn-secondary-link">
                            Cancelar
                        </a>

                        <button type="submit" class="btn-primary">
                            Guardar configuración
                        </button>
                    </div>

                </form>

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