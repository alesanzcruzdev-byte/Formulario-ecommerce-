<?php
session_start();

require_once __DIR__ . '/config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Debes introducir usuario y contraseña.';
    } else {
        $stmt = $pdo->prepare("
            SELECT 
                u.id,
                u.nombre,
                u.email,
                u.password_hash,
                u.password_must_change,
                u.activo,
                r.nombre AS rol
            FROM usuarios u
            INNER JOIN roles r ON r.id = u.rol_id
            WHERE u.email = :email
            LIMIT 1
        ");

        $stmt->execute(['email' => $email]);
        $usuario = $stmt->fetch();

        if (!$usuario || !password_verify($password, $usuario['password_hash'])) {
            $error = 'Usuario o contraseña incorrectos.';
        } elseif ((int)$usuario['activo'] !== 1) {
            $error = 'El usuario está inactivo.';
        } else {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            $_SESSION['usuario_email'] = $usuario['email'];
            $_SESSION['usuario_rol'] = $usuario['rol'];
            $_SESSION['password_must_change'] = (int)$usuario['password_must_change'];

            $stmtUpdateLogin = $pdo->prepare("
                UPDATE usuarios
                SET ultimo_login = NOW()
                WHERE id = :id
            ");

            $stmtUpdateLogin->execute([
                'id' => $usuario['id']
            ]);

            if ((int)$usuario['password_must_change'] === 1) {
                header('Location: cambiar_password.php');
                exit;
            }

            header('Location: dashboard.php');
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Login - ecomPruebas</title>
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body class="login-body" style="background-image: url('img/loginback.png');">
    <div class="login-wrapper">
        <div class="login-container">
            <h1>ecomPruebas</h1>
            <p>Acceso a formularios de pruebas</p>

            <?php if ($error): ?>
                <div class="alert-error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <label for="email">Usuario</label>
                <input type="email" id="email" name="email" required>

                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required>

                <button type="submit">Iniciar sesión</button>
            </form>
        </div>
    </div>
</body>

</html>