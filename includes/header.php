<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Usuario';
$rolUsuario = $_SESSION['usuario_rol'] ?? '';
?>

<header class="topbar">
    <div class="topbar-left">
        <?php require_once __DIR__ . '/../config/app.php'; ?>

        <a href="<?= BASE_URL ?>dashboard.php" class="brand-link brand-logo-link">
            <img
                src="<?= BASE_URL ?>img/home.png"
                alt="ecomPruebas"
                class="brand-logo-img">
        </a>
    </div>

    <div class="topbar-right">
        <div class="user-info">
            <span>Bienvenido,</span>
            <strong><?= htmlspecialchars($nombreUsuario) ?></strong>
        </div>

        <a href="<?= BASE_URL ?>logout.php" class="logout-icon" title="Cerrar sesión">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                <polyline points="16 17 21 12 16 7" />
                <line x1="21" y1="12" x2="9" y2="12" />
            </svg>
        </a>
    </div>
</header>