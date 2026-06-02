<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/app.php';

requireLogin();

$errores = [];
$mensajeOk = '';

$usuarioId = (int)($_SESSION['usuario_id'] ?? 0);

$stmtUsuario = $pdo->prepare("
    SELECT 
        id,
        nombre,
        email,
        password_hash,
        password_must_change
    FROM usuarios
    WHERE id = :id
    LIMIT 1
");

$stmtUsuario->execute([
    'id' => $usuarioId
]);

$usuario = $stmtUsuario->fetch();

if (!$usuario) {
    session_unset();
    session_destroy();

    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $passwordActual = $_POST['password_actual'] ?? '';
    $passwordNueva = $_POST['password_nueva'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($passwordActual === '') {
        $errores[] = 'Debes introducir tu contraseña actual.';
    }

    if ($passwordNueva === '') {
        $errores[] = 'Debes introducir una nueva contraseña.';
    } elseif (strlen($passwordNueva) < 8) {
        $errores[] = 'La nueva contraseña debe tener al menos 8 caracteres.';
    }

    if ($passwordNueva !== $passwordConfirm) {
        $errores[] = 'La confirmación de contraseña no coincide.';
    }

    if ($passwordActual !== '' && !password_verify($passwordActual, $usuario['password_hash'])) {
        $errores[] = 'La contraseña actual no es correcta.';
    }

    if ($passwordActual !== '' && $passwordNueva !== '' && $passwordActual === $passwordNueva) {
        $errores[] = 'La nueva contraseña no puede ser igual a la contraseña actual.';
    }

    if (empty($errores)) {
        try {
            $nuevoHash = password_hash($passwordNueva, PASSWORD_DEFAULT);

            $stmtUpdate = $pdo->prepare("
                UPDATE usuarios
                SET 
                    password_hash = :password_hash,
                    password_must_change = 0
                WHERE id = :id
            ");

            $stmtUpdate->execute([
                'password_hash' => $nuevoHash,
                'id' => $usuarioId
            ]);

            $_SESSION['password_must_change'] = 0;

            header('Location: ' . BASE_URL . 'dashboard.php');
            exit;
        } catch (Exception $e) {
            $errores[] = 'No se pudo actualizar la contraseña. Inténtalo de nuevo.';
        }
    }
}

$esCambioObligatorio = ((int)$usuario['password_must_change'] === 1);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cambiar contraseña - ecomPruebas</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= BASE_URL ?>css/estilos.css">
</head>
<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="app-layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main-area">

        <main class="main-content">
            <div class="page-title">
                <h1>Cambiar contraseña</h1>

                <?php if ($esCambioObligatorio): ?>
                    <p>Por seguridad, debes cambiar tu contraseña antes de continuar.</p>
                <?php else: ?>
                    <p>Desde aquí puedes actualizar tu contraseña de acceso.</p>
                <?php endif; ?>
            </div>

            <?php if (!empty($errores)): ?>
                <div class="alert-error">
                    <?php foreach ($errores as $error): ?>
                        <div><?= htmlspecialchars($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <section class="form-card password-card">
                <form method="POST" action="cambiar_password.php" class="admin-form">

                    <div class="form-grid">
                        <div class="form-group form-group-full">
                            <label for="password_actual">Contraseña actual</label>
                            <input
                                type="password"
                                id="password_actual"
                                name="password_actual"
                                required
                                autocomplete="current-password"
                            >
                        </div>

                        <div class="form-group">
                            <label for="password_nueva">Nueva contraseña</label>
                            <input
                                type="password"
                                id="password_nueva"
                                name="password_nueva"
                                required
                                autocomplete="new-password"
                            >
                        </div>

                        <div class="form-group">
                            <label for="password_confirm">Confirmar nueva contraseña</label>
                            <input
                                type="password"
                                id="password_confirm"
                                name="password_confirm"
                                required
                                autocomplete="new-password"
                            >
                        </div>
                    </div>

                    <div class="form-help-box">
                        <strong>Recomendación:</strong>
                        utiliza una contraseña de al menos 8 caracteres. Más adelante podemos reforzar esta validación exigiendo mayúsculas, minúsculas, números y símbolos.
                    </div>

                    <div class="form-actions form-actions-between">
                        <?php if (!$esCambioObligatorio): ?>
                            <a href="<?= BASE_URL ?>dashboard.php" class="btn-secondary-link">
                                Cancelar
                            </a>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>

                        <button type="submit" class="btn-primary">
                            Guardar contraseña
                        </button>
                    </div>

                </form>
            </section>
        </main>

        <?php include __DIR__ . '/includes/footer.php'; ?>

    </div>
</div>

</body>
</html>