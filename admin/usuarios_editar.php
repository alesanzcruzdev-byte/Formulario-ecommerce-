<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();
requirePermiso($pdo, 'gestionar_usuarios');

$errores = [];
$mensajeOk = '';

$usuarioId = (int)($_GET['id'] ?? 0);

if ($usuarioId <= 0) {
    header('Location: ' . BASE_URL . 'admin/usuarios.php');
    exit;
}

function formatearFechaUsuario(?string $fecha): string
{
    if (!$fecha) {
        return 'Sin registro';
    }

    return date('d/m/Y H:i', strtotime($fecha));
}

$stmtUsuario = $pdo->prepare("
    SELECT 
        u.id,
        u.nombre,
        u.email,
        u.rol_id,
        u.activo,
        u.password_must_change,
        u.ultimo_login,
        u.created_at,
        u.updated_at,
        r.nombre AS rol_nombre
    FROM usuarios u
    INNER JOIN roles r ON r.id = u.rol_id
    WHERE u.id = :id
    LIMIT 1
");

$stmtUsuario->execute([
    'id' => $usuarioId
]);

$usuario = $stmtUsuario->fetch();

if (!$usuario) {
    header('Location: ' . BASE_URL . 'admin/usuarios.php');
    exit;
}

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

$stmtServiciosUsuario = $pdo->prepare("
    SELECT servicio_id
    FROM usuario_servicio
    WHERE usuario_id = :usuario_id
");
$stmtServiciosUsuario->execute([
    'usuario_id' => $usuarioId
]);
$serviciosUsuario = array_map('strval', array_column($stmtServiciosUsuario->fetchAll(), 'servicio_id'));

$stmtPermisosUsuario = $pdo->prepare("
    SELECT permiso_id
    FROM usuario_permiso
    WHERE usuario_id = :usuario_id
");
$stmtPermisosUsuario->execute([
    'usuario_id' => $usuarioId
]);
$permisosUsuario = array_map('strval', array_column($stmtPermisosUsuario->fetchAll(), 'permiso_id'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $rolId = (int)($_POST['rol_id'] ?? 0);
    $activo = isset($_POST['activo']) ? 1 : 0;
    $passwordMustChange = isset($_POST['password_must_change']) ? 1 : 0;

    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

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

    if ($rolId <= 0) {
        $errores[] = 'Debes seleccionar un rol.';
    }

    if (empty($serviciosSeleccionados)) {
        $errores[] = 'Debes asignar al menos un servicio.';
    }

    if ($password !== '' || $passwordConfirm !== '') {
        if (strlen($password) < 8) {
            $errores[] = 'La nueva contraseña debe tener al menos 8 caracteres.';
        }

        if ($password !== $passwordConfirm) {
            $errores[] = 'Las contraseñas no coinciden.';
        }
    }

    if (empty($errores)) {
        $stmtExiste = $pdo->prepare("
            SELECT id
            FROM usuarios
            WHERE email = :email
            AND id <> :id
            LIMIT 1
        ");
        $stmtExiste->execute([
            'email' => $email,
            'id' => $usuarioId
        ]);

        if ($stmtExiste->fetch()) {
            $errores[] = 'Ya existe otro usuario con ese email.';
        }
    }

    if (empty($errores)) {
        try {
            $pdo->beginTransaction();

            if ($password !== '') {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $stmtUpdateUsuario = $pdo->prepare("
                    UPDATE usuarios
                    SET 
                        nombre = :nombre,
                        email = :email,
                        rol_id = :rol_id,
                        activo = :activo,
                        password_hash = :password_hash,
                        password_must_change = :password_must_change
                    WHERE id = :id
                ");

                $stmtUpdateUsuario->execute([
                    'nombre' => $nombre,
                    'email' => $email,
                    'rol_id' => $rolId,
                    'activo' => $activo,
                    'password_hash' => $passwordHash,
                    'password_must_change' => $passwordMustChange,
                    'id' => $usuarioId
                ]);
            } else {
                $stmtUpdateUsuario = $pdo->prepare("
                    UPDATE usuarios
                    SET 
                        nombre = :nombre,
                        email = :email,
                        rol_id = :rol_id,
                        activo = :activo
                    WHERE id = :id
                ");

                $stmtUpdateUsuario->execute([
                    'nombre' => $nombre,
                    'email' => $email,
                    'rol_id' => $rolId,
                    'activo' => $activo,
                    'id' => $usuarioId
                ]);
            }

            $stmtDeleteServicios = $pdo->prepare("
                DELETE FROM usuario_servicio
                WHERE usuario_id = :usuario_id
            ");
            $stmtDeleteServicios->execute([
                'usuario_id' => $usuarioId
            ]);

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
                    'servicio_id' => (int)$servicioId
                ]);
            }

            $stmtDeletePermisos = $pdo->prepare("
                DELETE FROM usuario_permiso
                WHERE usuario_id = :usuario_id
            ");
            $stmtDeletePermisos->execute([
                'usuario_id' => $usuarioId
            ]);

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
                        'permiso_id' => (int)$permisoId
                    ]);
                }
            }

            $pdo->commit();

            $mensajeOk = 'Usuario actualizado correctamente.';

            $stmtUsuario->execute([
                'id' => $usuarioId
            ]);
            $usuario = $stmtUsuario->fetch();

            $serviciosUsuario = array_map('strval', $serviciosSeleccionados);
            $permisosUsuario = array_map('strval', $permisosSeleccionados);
        } catch (Exception $e) {
            $pdo->rollBack();
            $errores[] = 'No se pudo actualizar el usuario. Revisa los datos e inténtalo de nuevo.';
        }
    }
}

$valNombre = $_POST['nombre'] ?? $usuario['nombre'];
$valEmail = $_POST['email'] ?? $usuario['email'];
$valRolId = (int)($_POST['rol_id'] ?? $usuario['rol_id']);
$valActivo = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? isset($_POST['activo'])
    : ((int)$usuario['activo'] === 1);
$valPasswordMustChange = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? isset($_POST['password_must_change'])
    : ((int)$usuario['password_must_change'] === 1);

$serviciosSeleccionadosVista = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? array_map('strval', ($_POST['servicios'] ?? []))
    : $serviciosUsuario;

$permisosSeleccionadosVista = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? array_map('strval', ($_POST['permisos'] ?? []))
    : $permisosUsuario;
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Editar usuario - ecomPruebas</title>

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
                        <h1>Editar usuario</h1>
                        <p>Modifica los datos del usuario, sus servicios y sus permisos opcionales.</p>
                    </div>

                    <a href="<?= BASE_URL ?>admin/usuarios.php" class="btn-secondary-link">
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
                        <span class="summary-label">Usuario</span>
                        <strong><?= htmlspecialchars($usuario['nombre']) ?></strong>
                    </div>

                    <div>
                        <span class="summary-label">Creado</span>
                        <strong><?= htmlspecialchars(formatearFechaUsuario($usuario['created_at'])) ?></strong>
                    </div>

                    <div>
                        <span class="summary-label">Última modificación</span>
                        <strong><?= htmlspecialchars(formatearFechaUsuario($usuario['updated_at'])) ?></strong>
                    </div>

                    <div>
                        <span class="summary-label">Última conexión</span>
                        <strong><?= htmlspecialchars(formatearFechaUsuario($usuario['ultimo_login'])) ?></strong>
                    </div>
                </section>

                <section class="form-card">
                    <form method="POST" action="usuarios_editar.php?id=<?= (int)$usuarioId ?>" class="admin-form">

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nombre">Nombre completo</label>
                                <input
                                    type="text"
                                    id="nombre"
                                    name="nombre"
                                    value="<?= htmlspecialchars($valNombre) ?>"
                                    required>
                            </div>

                            <div class="form-group">
                                <label for="email">Email / usuario</label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="<?= htmlspecialchars($valEmail) ?>"
                                    required>
                            </div>

                            <div class="form-group">
                                <label for="rol_id">Rol</label>
                                <select id="rol_id" name="rol_id" required>
                                    <option value="">Selecciona un rol</option>
                                    <?php foreach ($roles as $rol): ?>
                                        <option
                                            value="<?= (int)$rol['id'] ?>"
                                            <?= ($valRolId === (int)$rol['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($rol['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="switch-label">Estado del usuario</label>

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

                            <div class="form-group">
                                <label class="switch-label">Cambio de contraseña</label>

                                <label class="toggle-switch">
                                    <input
                                        type="checkbox"
                                        name="password_must_change"
                                        value="1"
                                        <?= $valPasswordMustChange ? 'checked' : '' ?>>
                                    <span class="toggle-slider"></span>
                                    <strong><?= $valPasswordMustChange ? 'Requerido' : 'No requerido' ?></strong>
                                </label>
                            </div>

                            <div class="form-group">
                                <label for="password">Nueva contraseña</label>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    placeholder="Dejar vacío para no cambiar">
                            </div>

                            <div class="form-group">
                                <label for="password_confirm">Confirmar nueva contraseña</label>
                                <input
                                    type="password"
                                    id="password_confirm"
                                    name="password_confirm"
                                    placeholder="Dejar vacío para no cambiar">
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
                                            value="<?= (int)$servicio['id'] ?>"
                                            <?= in_array((string)$servicio['id'], $serviciosSeleccionadosVista, true) ? 'checked' : '' ?>>
                                        <span><?= htmlspecialchars($servicio['nombre']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-section">
                            <h2>Permisos opcionales</h2>
                            <p>Estos permisos se suman a los permisos base del rol seleccionado.</p>

                            <div class="checkbox-grid">
                                <?php foreach ($permisos as $permiso): ?>
                                    <label class="check-card check-card-large">
                                        <input
                                            type="checkbox"
                                            name="permisos[]"
                                            value="<?= (int)$permiso['id'] ?>"
                                            <?= in_array((string)$permiso['id'], $permisosSeleccionadosVista, true) ? 'checked' : '' ?>>
                                        <span>
                                            <strong><?= htmlspecialchars($permiso['nombre']) ?></strong>
                                            <small><?= htmlspecialchars($permiso['descripcion'] ?? $permiso['codigo']) ?></small>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-actions form-actions-between">
                            <a href="<?= BASE_URL ?>admin/usuarios.php" class="btn-secondary-link">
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
        document.querySelectorAll('.toggle-switch').forEach(function(switchEl) {
            const checkbox = switchEl.querySelector('input[type="checkbox"]');
            const text = switchEl.querySelector('strong');

            if (!checkbox || !text) {
                return;
            }

            checkbox.addEventListener('change', function() {
                if (checkbox.name === 'activo') {
                    text.textContent = checkbox.checked ? 'Activo' : 'Inactivo';
                }

                if (checkbox.name === 'password_must_change') {
                    text.textContent = checkbox.checked ? 'Requerido' : 'No requerido';
                }
            });
        });
    </script>

</body>

</html>