<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../libs/redsys/apiRedsys.php';

requireAccesoFormulario($pdo, 'formularios/Redsys/pagos-programados-redireccion.php');

function amountToCents(string $amount): int
{
    $amount = trim($amount);

    if (str_contains($amount, ',') || str_contains($amount, '.')) {
        $normalized = str_replace('.', '', $amount);
        $normalized = str_replace(',', '.', $normalized);

        return (int)round(((float)$normalized) * 100);
    }

    return (int)$amount;
}

function getRedsysUrl(string $env): string
{
    if ($env === 'SIS') {
        return 'https://sis.redsys.es/sis/realizarPago';
    }

    if ($env === 'SIS-I') {
        return 'https://sis-i.redsys.es:25443/sis/realizarPago';
    }

    return 'https://sis-t.redsys.es:25443/sis/realizarPago';
}

function calcularSiguienteFecha(DateTime $date, string $periodicidad): DateTime
{
    $next = clone $date;

    if ($periodicidad === 'diaria') {
        $next->modify('+1 day');
    } elseif ($periodicidad === 'semanal') {
        $next->modify('+1 week');
    } else {
        $next->modify('+1 month');
    }

    return $next;
}

function generarFechasEjecucion(string $fechaInicio, string $periodicidad, int $numeroPagos): array
{
    $fechas = [];

    if ($fechaInicio === '' || $numeroPagos <= 0) {
        return $fechas;
    }

    $date = new DateTime($fechaInicio);

    for ($i = 1; $i <= $numeroPagos; $i++) {
        $fechas[] = [
            'numero' => $i,
            'fecha' => $date->format('Y-m-d')
        ];

        $date = calcularSiguienteFecha($date, $periodicidad);
    }

    return $fechas;
}

try {
    $nombre = trim($_POST['nombre_programado'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $entorno = trim($_POST['entorno'] ?? 'SIS-T');
    $merchantCode = trim($_POST['merchant_code'] ?? '');
    $terminal = trim($_POST['terminal'] ?? '');
    $secretKey = trim($_POST['secret_key'] ?? '');
    $orderId = trim($_POST['order_id'] ?? '');
    $amount = amountToCents($_POST['amount'] ?? '0');
    $currency = trim($_POST['currency'] ?? '978');
    $modoEjecucion = trim($_POST['modo_ejecucion'] ?? 'programado');
    $periodicidad = trim($_POST['periodicidad'] ?? 'mensual');
    $numeroPagos = (int)($_POST['numero_pagos'] ?? 0);
    $maxEjecuciones = trim($_POST['max_ejecuciones'] ?? '');
    $maxEjecuciones = $maxEjecuciones !== '' ? (int)$maxEjecuciones : null;
    $fechaInicio = trim($_POST['fecha_inicio'] ?? '');

    if ($nombre === '' || $merchantCode === '' || $terminal === '' || $secretKey === '' || $orderId === '') {
        throw new RuntimeException('Faltan datos obligatorios.');
    }

    if ($amount <= 0) {
        throw new RuntimeException('El importe no es válido.');
    }

    if (!in_array($modoEjecucion, ['programado', 'manual'], true)) {
        throw new RuntimeException('Modo de ejecución no válido.');
    }

    if ($modoEjecucion === 'programado') {
        if (!in_array($periodicidad, ['diaria', 'semanal', 'mensual'], true)) {
            throw new RuntimeException('Periodicidad no válida.');
        }

        if ($numeroPagos <= 0) {
            throw new RuntimeException('El número de pagos debe ser superior a cero.');
        }

        if ($fechaInicio === '') {
            throw new RuntimeException('La fecha de inicio es obligatoria para pagos programados.');
        }
    } else {
        $periodicidad = 'mensual';
        $numeroPagos = 0;
        $fechaInicio = '';
    }

    $stmtFormulario = $pdo->prepare("
        SELECT id, servicio_id
        FROM formularios
        WHERE ruta = :ruta
        LIMIT 1
    ");

    $stmtFormulario->execute([
        'ruta' => 'formularios/Redsys/pagos-programados-redireccion.php'
    ]);

    $formulario = $stmtFormulario->fetch();

    $formularioId = $formulario ? (int)$formulario['id'] : null;
    $servicioId = $formulario ? (int)$formulario['servicio_id'] : 1;

    $amountDisplay = number_format($amount / 100, 2, ',', '.') . ' €';
    $fechasEjecucion = [];

    if ($modoEjecucion === 'programado') {
        $fechasEjecucion = generarFechasEjecucion($fechaInicio, $periodicidad, $numeroPagos);
    }

    $proximaEjecucion = $fechasEjecucion[0]['fecha'] ?? null;

    $pdo->beginTransaction();

    $stmtProgramado = $pdo->prepare("
        INSERT INTO pagos_programados (
            servicio_id,
            formulario_id,
            usuario_id,
            nombre,
            descripcion,
            canal_alta,
            modo_ejecucion,
            estado,
            env,
            merchant_code,
            terminal,
            currency,
            amount,
            amount_display,
            periodicidad,
            numero_pagos,
            max_ejecuciones,
            fecha_inicio,
            proxima_ejecucion,
            initial_order_id
        ) VALUES (
            :servicio_id,
            :formulario_id,
            :usuario_id,
            :nombre,
            :descripcion,
            'redireccion',
            :modo_ejecucion,
            'pendiente_token',
            :env,
            :merchant_code,
            :terminal,
            :currency,
            :amount,
            :amount_display,
            :periodicidad,
            :numero_pagos,
            :max_ejecuciones,
            :fecha_inicio,
            :proxima_ejecucion,
            :initial_order_id
        )
    ");

    $stmtProgramado->execute([
        'servicio_id' => $servicioId,
        'formulario_id' => $formularioId,
        'usuario_id' => $_SESSION['usuario_id'] ?? null,
        'nombre' => $nombre,
        'descripcion' => $descripcion !== '' ? $descripcion : null,
        'env' => $entorno,
        'merchant_code' => $merchantCode,
        'terminal' => $terminal,
        'currency' => $currency,
        'amount' => $amount,
        'amount_display' => $amountDisplay,
        'periodicidad' => $periodicidad,
        'numero_pagos' => $numeroPagos,
        'fecha_inicio' => $fechaInicio !== '' ? $fechaInicio : null,
        'proxima_ejecucion' => $proximaEjecucion,
        'modo_ejecucion' => $modoEjecucion,
        'max_ejecuciones' => $maxEjecuciones,
        'initial_order_id' => $orderId
    ]);

    $pagoProgramadoId = (int)$pdo->lastInsertId();

    if (!empty($fechasEjecucion)) {
        $stmtEjecucion = $pdo->prepare("
        INSERT INTO pagos_programados_ejecuciones (
            pago_programado_id,
            numero_ejecucion,
            fecha_prevista,
            amount,
            amount_display,
            estado
        ) VALUES (
            :pago_programado_id,
            :numero_ejecucion,
            :fecha_prevista,
            :amount,
            :amount_display,
            'pendiente'
        )
    ");

        foreach ($fechasEjecucion as $ejecucion) {
            $stmtEjecucion->execute([
                'pago_programado_id' => $pagoProgramadoId,
                'numero_ejecucion' => $ejecucion['numero'],
                'fecha_prevista' => $ejecucion['fecha'],
                'amount' => $amount,
                'amount_display' => $amountDisplay
            ]);
        }
    }

    $params = [
        'Ds_Merchant_MerchantCode' => $merchantCode,
        'Ds_Merchant_Terminal' => $terminal,
        'Ds_Merchant_TransactionType' => '0',
        'Ds_Merchant_Order' => $orderId,
        'Ds_Merchant_Amount' => (string)$amount,
        'Ds_Merchant_Currency' => $currency,
        'Ds_Merchant_Identifier' => 'REQUIRED',
        'Ds_Merchant_COF_INI' => 'S',
        'Ds_Merchant_COF_TYPE' => 'R',
        'Ds_Merchant_ProductDescription' => $descripcion !== '' ? $descripcion : $nombre,
        'Ds_Merchant_MerchantData' => 'PP:' . $pagoProgramadoId,
        'Ds_Merchant_MerchantURL' => BASE_URL . 'resultado/notificacion_redsys.php',
        'Ds_Merchant_UrlOK' => BASE_URL . 'resultado/ok.php?from=pagos_programados',
        'Ds_Merchant_UrlKO' => BASE_URL . 'resultado/ko.php?from=pagos_programados',
    ];

    $miObj = new RedsysAPI();

    foreach ($params as $key => $value) {
        if ($value !== null && $value !== '') {
            $miObj->setParameter($key, (string)$value);
        }
    }

    $merchantParameters = $miObj->createMerchantParameters();
    $signature = $miObj->createMerchantSignature($secretKey);
    $signatureVersion = 'HMAC_SHA256_V1';

    $stmtHist = $pdo->prepare("
        INSERT INTO historico_operaciones (
            pago_programado_id,
            servicio_id,
            formulario_id,
            usuario_id,
            env,
            action,
            order_id,
            merchant_code,
            terminal,
            transaction_type,
            currency,
            amount,
            amount_display,
            signature_type,
            signature_version,
            status,
            result_code,
            result_text,
            request_json,
            response_json
        ) VALUES (
            :pago_programado_id,
            :servicio_id,
            :formulario_id,
            :usuario_id,
            :env,
            'redireccion_programada_alta',
            :order_id,
            :merchant_code,
            :terminal,
            '0',
            :currency,
            :amount,
            :amount_display,
            'sha256',
            :signature_version,
            'CREATED',
            NULL,
            'Alta de pago programado enviada a Redsys',
            :request_json,
            NULL
        )
    ");

    $stmtHist->execute([
        'pago_programado_id' => $pagoProgramadoId,
        'servicio_id' => $servicioId,
        'formulario_id' => $formularioId,
        'usuario_id' => $_SESSION['usuario_id'] ?? null,
        'env' => $entorno,
        'order_id' => $orderId,
        'merchant_code' => $merchantCode,
        'terminal' => $terminal,
        'currency' => $currency,
        'amount' => $amount,
        'amount_display' => $amountDisplay,
        'signature_version' => $signatureVersion,
        'request_json' => json_encode([
            'merchant_params' => $params,
            'redsys_payload' => [
                'Ds_SignatureVersion' => $signatureVersion,
                'Ds_MerchantParameters' => $merchantParameters,
                'Ds_Signature' => $signature
            ],
            'pago_programado_id' => $pagoProgramadoId
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    ]);

    $histId = (int)$pdo->lastInsertId();

    $stmtUpdateProgramado = $pdo->prepare("
        UPDATE pagos_programados
        SET initial_operation_id = :initial_operation_id
        WHERE id = :id
    ");

    $stmtUpdateProgramado->execute([
        'initial_operation_id' => $histId,
        'id' => $pagoProgramadoId
    ]);

    $pdo->commit();

    $redsysUrl = getRedsysUrl($entorno);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);
    echo 'Error preparando pago programado: ' . htmlspecialchars($e->getMessage());
    exit;
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Redirigiendo a Redsys - ecomPruebas</title>
</head>

<body>
    <form id="redsysForm" method="POST" action="<?= htmlspecialchars($redsysUrl) ?>">
        <input type="hidden" name="Ds_SignatureVersion" value="<?= htmlspecialchars($signatureVersion) ?>">
        <input type="hidden" name="Ds_MerchantParameters" value="<?= htmlspecialchars($merchantParameters) ?>">
        <input type="hidden" name="Ds_Signature" value="<?= htmlspecialchars($signature) ?>">
    </form>

    <script>
        document.getElementById('redsysForm').submit();
    </script>
</body>

</html>