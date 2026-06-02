<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();
requirePermiso($pdo, 'gestionar_usuarios');

$errores = [];
$mensajeOk = '';

$stmtRoles = $pdo->query("
    SELECT id, nombre, descripcion
    FROM roles
    ORDER BY id ASC
");
$roles = $stmtRoles->fetchAll();

$stmtServicios = $pdo->query("
    SELECT id, nombre
    FROM servicios
    WHERE activo = 1
    ORDER BY nombre ASC
");
$servicios = $stmtServicios->fetchAll();

$stmtPermisos = $pdo->query("
    SELECT id, codigo, nombre, descripcion
    FROM permisos
    ORDER BY nombre ASC
");
$permisos = $stmtPermisos->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $rolId = (int) ($_POST['rol_id'] ?? 0);
    $serviciosSeleccionados = $_POST['servicios'] ?? [];
    $permisosSeleccionados = $_POST['permisos'] ?? [];

    if ($nombre === '') {
        $errores[] = 'El nombre es obligatorio.';
    }

    if ($email === '') {
        $errores[] = 'El email es obligatorio.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El email no tiene un formato válido.';
    }

    if ($password === '') {
        $errores[] = 'La contraseña es obligatoria.';
    } elseif (strlen($password) < 8) {
        $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
    }

    if ($password !== $passwordConfirm) {
        $errores[] = 'Las contraseñas no coinciden.';
    }

    if ($rolId <= 0) {
        $errores[] = 'Debes seleccionar un rol.';
    }

    if (empty($serviciosSeleccionados)) {
        $errores[] = 'Debes asignar al menos un servicio.';
    }

    if (empty($errores)) {
        $stmtExiste = $pdo->prepare("
            SELECT id
            FROM usuarios
            WHERE email = :email
            LIMIT 1
        ");
        $stmtExiste->execute([
            'email' => $email
        ]);

        if ($stmtExiste->fetch()) {
            $errores[] = 'Ya existe un usuario con ese email.';
        }
    }

    if (empty($errores)) {
        try {
            $pdo->beginTransaction();

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmtInsertUsuario = $pdo->prepare("
                INSERT INTO usuarios (
                    nombre,
                    email,
                    password_hash,
                    password_must_change,
                    rol_id,
                    activo
                ) VALUES (
                    :nombre,
                    :email,
                    :password_hash,
                    1,
                    :rol_id,
                    1
                )
            ");

            $stmtInsertUsuario->execute([
                'nombre' => $nombre,
                'email' => $email,
                'password_hash' => $passwordHash,
                'rol_id' => $rolId
            ]);

            $usuarioId = (int) $pdo->lastInsertId();

            $stmtInsertServicio = $pdo->prepare("
                INSERT INTO usuario_servicio (
                    usuario_id,
                    servicio_id
                ) VALUES (
                    :usuario_id,
                    :servicio_id
                )
            ");

            foreach ($serviciosSeleccionados as $servicioId) {
                $stmtInsertServicio->execute([
                    'usuario_id' => $usuarioId,
                    'servicio_id' => (int) $servicioId
                ]);
            }

            if (!empty($permisosSeleccionados)) {
                $stmtInsertPermiso = $pdo->prepare("
                    INSERT INTO usuario_permiso (
                        usuario_id,
                        permiso_id
                    ) VALUES (
                        :usuario_id,
                        :permiso_id
                    )
                ");

                foreach ($permisosSeleccionados as $permisoId) {
                    $stmtInsertPermiso->execute([
                        'usuario_id' => $usuarioId,
                        'permiso_id' => (int) $permisoId
                    ]);
                }
            }

            $pdo->commit();

            $mensajeOk = 'Usuario creado correctamente.';

            $_POST = [];
        } catch (Exception $e) {
            $pdo->rollBack();
            $errores[] = 'No se pudo crear el usuario. Revisa los datos e inténtalo de nuevo.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Crear usuario - ecomPruebas</title>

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
            <div class="page-title">
                <h1>Crear usuario</h1>
                <p>Alta de usuarios con rol, servicios asignados y permisos opcionales.</p>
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
                <form method="POST" action="usuarios_crear.php" class="admin-form">

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="nombre">Nombre completo</label>
                            <input
                                type="text"
                                id="nombre"
                                name="nombre"
                                value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="email">Email / usuario</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="password">Contraseña</label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="password_confirm">Confirmar contraseña</label>
                            <input
                                type="password"
                                id="password_confirm"
                                name="password_confirm"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="rol_id">Rol</label>
                            <select id="rol_id" name="rol_id" required>
                                <option value="">Selecciona un rol</option>
                                <?php foreach ($roles as $rol): ?>
                                    <option
                                        value="<?= (int) $rol['id'] ?>"
                                        <?= ((int)($_POST['rol_id'] ?? 0) === (int)$rol['id']) ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($rol['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-section">
                        <h2>Servicios asignados</h2>
                        <p>Selecciona uno o varios servicios a los que tendrá acceso el usuario.</p>

                        <div class="checkbox-grid">
                            <?php foreach ($servicios as $servicio): ?>
                                <label class="check-card">
                                    <input
                                        type="checkbox"
                                        name="servicios[]"
                                        value="<?= (int) $servicio['id'] ?>"
                                        <?= in_array((string)$servicio['id'], $_POST['servicios'] ?? [], true) ? 'checked' : '' ?>
                                    >
                                    <span><?= htmlspecialchars($servicio['nombre']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-section">
                        <h2>Permisos opcionales</h2>
                        <p>Estos permisos permiten ampliar capacidades concretas a usuarios o supervisores específicos.</p>

                        <div class="checkbox-grid">
                            <?php foreach ($permisos as $permiso): ?>
                                <label class="check-card check-card-large">
                                    <input
                                        type="checkbox"
                                        name="permisos[]"
                                        value="<?= (int) $permiso['id'] ?>"
                                        <?= in_array((string)$permiso['id'], $_POST['permisos'] ?? [], true) ? 'checked' : '' ?>
                                    >
                                    <span>
                                        <strong><?= htmlspecialchars($permiso['nombre']) ?></strong>
                                        <small><?= htmlspecialchars($permiso['descripcion'] ?? $permiso['codigo']) ?></small>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary">
                            Crear usuario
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