<?php

require_once __DIR__ . '/../config/app.php';

$from = $_GET['from'] ?? 'redireccion';

$continueUrl = BASE_URL . 'servicios/ver.php?id=1';

if ($from === 'redireccion') {
    $continueUrl = BASE_URL . 'formularios/Redsys/redireccion.php';
} elseif ($from === 'pagos_programados') {
    $continueUrl = BASE_URL . 'formularios/Redsys/pagos-programados-redireccion.php';
} elseif ($from === 'rest') {
    $continueUrl = BASE_URL . 'formularios/Redsys/rest.php';
}

$order = $_GET['Ds_Order'] ?? $_GET['Ds_Merchant_Order'] ?? $_GET['order'] ?? '';
$amount = $_GET['Ds_Amount'] ?? $_GET['amount'] ?? '';
$response = $_GET['Ds_Response'] ?? $_GET['response'] ?? '';
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Operación KO - ecomPruebas</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>css/estilos.css">
</head>

<body>

    <div class="result-page-wrapper">
        <section class="result-card result-card-ko">
            <div class="result-icon result-icon-ko">
                ✕
            </div>

            <h1>Operación rechazada</h1>

            <p>
                La operación no se ha podido completar correctamente.
            </p>

            <div class="result-summary">
                <?php if ($order): ?>
                    <div>
                        <span>Pedido</span>
                        <strong><?= htmlspecialchars($order) ?></strong>
                    </div>
                <?php endif; ?>

                <?php if ($amount): ?>
                    <div>
                        <span>Importe</span>
                        <strong><?= htmlspecialchars($amount) ?></strong>
                    </div>
                <?php endif; ?>

                <?php if ($response): ?>
                    <div>
                        <span>Respuesta</span>
                        <strong><?= htmlspecialchars($response) ?></strong>
                    </div>
                <?php endif; ?>
            </div>

            <a href="<?= htmlspecialchars($continueUrl) ?>" class="btn-primary-link result-continue-btn">
                Continuar
            </a>
        </section>
    </div>

</body>

</html>