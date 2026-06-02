<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();
requirePermiso($pdo, 'gestionar_servicios');

$errores = [];
$mensajeOk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');

    if ($nombre === '') {
        $errores[] = 'El nombre del servicio es obligatorio.';
    }

    if (empty($errores)) {
        $stmtExiste = $pdo->prepare("
            SELECT id
            FROM servicios
            WHERE nombre = :nombre
            LIMIT 1
        ");

        $stmtExiste->execute([
            'nombre' => $nombre
        ]);

        if ($stmtExiste->fetch()) {
            $errores[] = 'Ya existe un servicio con ese nombre.';
        }
    }

    if (empty($errores)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO servicios (
                    nombre,
                    descripcion,
                    activo
                ) VALUES (
                    :nombre,
                    :descripcion,
                    1
                )
            ");

            $stmt->execute([
                'nombre' => $nombre,
                'descripcion' => $descripcion !== '' ? $descripcion : null
            ]);

            $mensajeOk = 'Servicio creado correctamente.';
            $_POST = [];
        } catch (Exception $e) {
            $errores[] = 'No se pudo crear el servicio.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Crear servicio - ecomPruebas</title>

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
                    <h1>Crear servicio</h1>
                    <p>Alta de un servicio que podrá contener uno o varios formularios de pruebas.</p>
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

            <section class="form-card">
                <form method="POST" action="servicios_crear.php" class="admin-form">

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="nombre">Nombre del servicio</label>
                            <input
                                type="text"
                                id="nombre"
                                name="nombre"
                                value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="descripcion">Descripción</label>
                            <input
                                type="text"
                                id="descripcion"
                                name="descripcion"
                                value="<?= htmlspecialchars($_POST['descripcion'] ?? '') ?>"
                                placeholder="Ejemplo: Formularios de prueba para Redsys"
                            >
                        </div>
                    </div>

                    <div class="form-actions form-actions-between">
                        <a href="<?= BASE_URL ?>admin/servicios.php" class="btn-secondary-link">
                            Cancelar
                        </a>

                        <button type="submit" class="btn-primary">
                            Crear servicio
                        </button>
                    </div>

                </form>
            </section>
        </main>

        <?php include __DIR__ . '/../includes/footer.php'; ?>

    </div>
</div>

</body>
</html>