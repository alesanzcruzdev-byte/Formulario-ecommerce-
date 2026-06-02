<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../libs/redsys/apiRedsys.php';

requireAccesoFormulario($pdo, 'formularios/Redsys/pagos-programados.php');

function generarOrderProgramado(): string
{
    $now = new DateTime();

    return $now->format('ymdHis');
}

function getRestEndpoint(string $entorno): string
{
    return $entorno === 'SIS'
        ? 'https://sis.redsys.es/sis/rest/trataPeticionREST'
        : 'https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST';
}

function callRedsysRest(string $endpoint, array $request): array
{
    $ch = curl_init($endpoint);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json; charset=utf-8',
        ],
        CURLOPT_POSTFIELDS => json_encode($request, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => 45,
        CURLOPT_CONNECTTIMEOUT => 20,
    ]);

    $raw = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    curl_close($ch);

    if ($raw === false) {
        throw new RuntimeException('Error cURL Redsys: ' . $curlError);
    }

    $decoded = json_decode($raw, true);

    return [
        'http_code' => $httpCode,
        'raw' => $raw,
        'json' => is_array($decoded) ? $decoded : null,
    ];
}

function buildSignedMitRequest(array $params, string $secretKey): array
{
    if (!class_exists('RedsysAPI')) {
        throw new RuntimeException('No se encontró la clase RedsysAPI.');
    }

    $miObj = new RedsysAPI();

    foreach ($params as $key => $value) {
        if ($value !== null && $value !== '') {
            $miObj->setParameter($key, (string)$value);
        }
    }

    return [
        'Ds_SignatureVersion' => 'HMAC_SHA256_V1',
        'Ds_MerchantParameters' => $miObj->createMerchantParameters(),
        'Ds_Signature' => $miObj->createMerchantSignature($secretKey),
    ];
}

function decodeRedsysResponse(?array $responseJson): array
{
    if (!$responseJson || empty($responseJson['Ds_MerchantParameters'])) {
        return [];
    }

    $b64 = strtr($responseJson['Ds_MerchantParameters'], '-_', '+/');
    $padding = strlen($b64) % 4;

    if ($padding > 0) {
        $b64 .= str_repeat('=', 4 - $padding);
    }

    $plain = base64_decode($b64, true);

    if ($plain === false) {
        return [];
    }

    $decoded = json_decode($plain, true);

    return is_array($decoded) ? $decoded : [];
}

function resolveSecretFromTemplate(PDO $pdo, string $merchantCode, string $terminal, string $env): ?string
{
    $stmt = $pdo->prepare("
        SELECT secret_key
        FROM plantillas_comercio
        WHERE merchant_code = :merchant_code
        AND terminal = :terminal
        AND entorno = :entorno
        AND activo = 1
        ORDER BY orden ASC, id ASC
        LIMIT 1
    ");

    $stmt->execute([
        'merchant_code' => $merchantCode,
        'terminal' => $terminal,
        'entorno' => $env
    ]);

    $row = $stmt->fetch();

    return $row ? (string)$row['secret_key'] : null;
}

function recalcularProximaEjecucion(PDO $pdo, int $pagoProgramadoId): ?string
{
    $stmt = $pdo->prepare("
        SELECT MIN(fecha_prevista) AS proxima
        FROM pagos_programados_ejecuciones
        WHERE pago_programado_id = :id
        AND estado = 'pendiente'
    ");

    $stmt->execute([
        'id' => $pagoProgramadoId
    ]);

    $row = $stmt->fetch();

    return $row && $row['proxima'] ? $row['proxima'] : null;
}

$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    header('Location: ' . BASE_URL . 'formularios/Redsys/pagos-programados.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmtPago = $pdo->prepare("
        SELECT *
        FROM pagos_programados
        WHERE id = :id
        AND servicio_id = 1
        LIMIT 1
        FOR UPDATE
    ");

    $stmtPago->execute([
        'id' => $id
    ]);

    $pago = $stmtPago->fetch();

    if (!$pago) {
        throw new RuntimeException('No se encontró el pago programado.');
    }

    if ($pago['estado'] !== 'activo') {
        throw new RuntimeException('El pago programado no está activo.');
    }

    if ((int)($pago['pausado'] ?? 0) === 1) {
        throw new RuntimeException('El pago programado está pausado. Reactívalo antes de ejecutar nuevos cobros.');
    }

    if (empty($pago['redsys_identifier'])) {
        throw new RuntimeException('El pago programado no tiene token/referencia Redsys.');
    }

    $stmtEjecucion = $pdo->prepare("
    SELECT *
    FROM pagos_programados_ejecuciones
    WHERE pago_programado_id = :id
    AND estado = 'pendiente'
    ORDER BY fecha_prevista ASC, numero_ejecucion ASC
    LIMIT 1
    FOR UPDATE
");

    $stmtEjecucion->execute([
        'id' => $id
    ]);

    $ejecucion = $stmtEjecucion->fetch();

    if (!$ejecucion && ($pago['modo_ejecucion'] ?? 'programado') === 'manual') {
        $stmtCount = $pdo->prepare("
        SELECT COUNT(*) AS total
        FROM pagos_programados_ejecuciones
        WHERE pago_programado_id = :id
    ");

        $stmtCount->execute([
            'id' => $id
        ]);

        $totalEjecuciones = (int)($stmtCount->fetch()['total'] ?? 0);
        $siguienteNumero = $totalEjecuciones + 1;

        if (!empty($pago['max_ejecuciones']) && $siguienteNumero > (int)$pago['max_ejecuciones']) {
            throw new RuntimeException('Se alcanzó el límite de ejecuciones manuales configurado.');
        }

        $amount = (int)$pago['amount'];
        $amountDisplay = $pago['amount_display'] ?: number_format($amount / 100, 2, ',', '.') . ' €';

        $stmtCreateManual = $pdo->prepare("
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
            CURDATE(),
            :amount,
            :amount_display,
            'pendiente'
        )
    ");

        $stmtCreateManual->execute([
            'pago_programado_id' => $id,
            'numero_ejecucion' => $siguienteNumero,
            'amount' => $amount,
            'amount_display' => $amountDisplay
        ]);

        $newExecutionId = (int)$pdo->lastInsertId();

        $stmtGetManual = $pdo->prepare("
        SELECT *
        FROM pagos_programados_ejecuciones
        WHERE id = :id
        LIMIT 1
        FOR UPDATE
    ");

        $stmtGetManual->execute([
            'id' => $newExecutionId
        ]);

        $ejecucion = $stmtGetManual->fetch();
    }

    if (!$ejecucion) {
        throw new RuntimeException('No hay ejecuciones pendientes para este pago programado.');
    }

    $secretKey = resolveSecretFromTemplate(
        $pdo,
        (string)$pago['merchant_code'],
        (string)$pago['terminal'],
        (string)$pago['env']
    );

    if (!$secretKey) {
        throw new RuntimeException('No se encontró contraseña de comercio para la plantilla asociada.');
    }

    $orderId = generarOrderProgramado();
    $amount = (int)$ejecucion['amount'];
    $amountDisplay = $ejecucion['amount_display'] ?: number_format($amount / 100, 2, ',', '.') . ' €';

    $params = [
        'Ds_Merchant_Order' => $orderId,
        'Ds_Merchant_MerchantCode' => (string)$pago['merchant_code'],
        'Ds_Merchant_Terminal' => (string)$pago['terminal'],
        'Ds_Merchant_Currency' => (string)$pago['currency'],
        'Ds_Merchant_TransactionType' => '0',
        'Ds_Merchant_Amount' => (string)$amount,

        // MIT / referencia Redsys
        'Ds_Merchant_Identifier' => (string)$pago['redsys_identifier'],
        'Ds_Merchant_COF_INI' => 'N',
        'Ds_Merchant_COF_TYPE' => 'R',
        'Ds_Merchant_Excep_SCA' => 'MIT',
        'Ds_Merchant_DirectPayment' => 'true',

        // Recomendado si se guardó en alta
        'Ds_Merchant_Cof_Txnid' => (string)($pago['redsys_cof_txnid'] ?? ''),

        // Trazabilidad interna
        'Ds_Merchant_MerchantData' => 'PP_EXEC:' . $pago['id'] . ':' . $ejecucion['id'],
    ];

    $endpoint = getRestEndpoint((string)$pago['env']);
    $signedRequest = buildSignedMitRequest($params, $secretKey);
    $response = callRedsysRest($endpoint, $signedRequest);
    $decodedResponse = decodeRedsysResponse($response['json']);

    $dsResponse = $decodedResponse['Ds_Response']
        ?? $decodedResponse['DS_RESPONSE']
        ?? ($response['json']['errorCode'] ?? null);

    $status = 'REST_RESPONSE';
    $executionStatus = 'fallido';
    $resultText = 'Respuesta MIT recibida';

    if ($dsResponse !== null) {
        $dsResponse = str_pad((string)$dsResponse, 4, '0', STR_PAD_LEFT);

        if (ctype_digit($dsResponse) && (int)$dsResponse >= 0 && (int)$dsResponse <= 99) {
            $status = 'OK';
            $executionStatus = 'ejecutado';
            $resultText = 'Cobro programado realizado correctamente';
        } else {
            $status = 'KO';
            $executionStatus = 'fallido';
            $resultText = 'Cobro programado rechazado';
        }
    }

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
            'rest_programado_mit',
            :order_id,
            :merchant_code,
            :terminal,
            '0',
            :currency,
            :amount,
            :amount_display,
            'sha256',
            :signature_version,
            :status,
            :result_code,
            :result_text,
            :request_json,
            :response_json
        )
    ");

    $stmtHist->execute([
        'pago_programado_id' => (int)$pago['id'],
        'servicio_id' => (int)$pago['servicio_id'],
        'formulario_id' => $pago['formulario_id'] ? (int)$pago['formulario_id'] : null,
        'usuario_id' => $_SESSION['usuario_id'] ?? null,
        'env' => (string)$pago['env'],
        'order_id' => $orderId,
        'merchant_code' => (string)$pago['merchant_code'],
        'terminal' => (string)$pago['terminal'],
        'currency' => (string)$pago['currency'],
        'amount' => $amount,
        'amount_display' => $amountDisplay,
        'signature_version' => $signedRequest['Ds_SignatureVersion'],
        'status' => $status,
        'result_code' => $dsResponse,
        'result_text' => $resultText,
        'request_json' => json_encode([
            'endpoint' => $endpoint,
            'merchant_params' => $params,
            'signed_request' => $signedRequest,
            'pago_programado_id' => (int)$pago['id'],
            'ejecucion_id' => (int)$ejecucion['id'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        'response_json' => json_encode([
            'raw' => $response,
            'decoded' => $decodedResponse
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    ]);

    $historicoId = (int)$pdo->lastInsertId();

    $stmtUpdateEjecucion = $pdo->prepare("
        UPDATE pagos_programados_ejecuciones
        SET
            estado = :estado,
            fecha_ejecucion = NOW(),
            historico_operacion_id = :historico_operacion_id,
            request_json = :request_json,
            response_json = :response_json,
            updated_at = NOW()
        WHERE id = :id
    ");

    $stmtUpdateEjecucion->execute([
        'estado' => $executionStatus,
        'historico_operacion_id' => $historicoId,
        'request_json' => json_encode([
            'endpoint' => $endpoint,
            'merchant_params' => $params,
            'signed_request' => $signedRequest
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        'response_json' => json_encode([
            'raw' => $response,
            'decoded' => $decodedResponse
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        'id' => (int)$ejecucion['id'],
    ]);

    $proxima = recalcularProximaEjecucion($pdo, (int)$pago['id']);

    $nuevoEstadoPago = $pago['estado'];

    if (($pago['modo_ejecucion'] ?? 'programado') === 'programado' && $proxima === null) {
        $nuevoEstadoPago = 'finalizado';
    }

    $stmtUpdatePago = $pdo->prepare("
        UPDATE pagos_programados
        SET
            estado = :estado,
            proxima_ejecucion = :proxima_ejecucion,
            updated_at = NOW()
        WHERE id = :id
    ");

    $stmtUpdatePago->execute([
        'estado' => $nuevoEstadoPago,
        'proxima_ejecucion' => $proxima,
        'id' => (int)$pago['id']
    ]);

    $pdo->commit();

    header('Location: ' . BASE_URL . 'formularios/Redsys/pago-programado-detalle.php?id=' . (int)$pago['id']);
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);

    $errorMessage = $e->getMessage();
    $backUrl = BASE_URL . 'formularios/Redsys/pago-programado-detalle.php?id=' . $id;
?>

    <!DOCTYPE html>
    <html lang="es">

    <head>
        <meta charset="UTF-8">
        <title>Error pago programado - ecomPruebas</title>
        <link rel="stylesheet" href="<?= BASE_URL ?>css/estilos.css">
    </head>

    <body>

        <?php include __DIR__ . '/../../includes/header.php'; ?>

        <div class="app-layout">

            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

            <div class="main-area">

                <main class="main-content">

                    <section class="form-card redsys-section" style="max-width: 760px;">
                        <div class="section-title-inline">
                            <div>
                                <h1>Error ejecutando pago programado</h1>
                                <p>No se ha podido ejecutar el siguiente pago pendiente.</p>
                            </div>

                            <span class="badge badge-error">ERROR</span>
                        </div>

                        <div class="form-help-box">
                            <strong>Detalle:</strong>
                            <?= htmlspecialchars($errorMessage) ?>
                        </div>

                        <div class="form-actions">
                            <a href="<?= htmlspecialchars($backUrl) ?>" class="btn-primary-link">
                                Volver al detalle
                            </a>

                            <a href="<?= BASE_URL ?>formularios/Redsys/pagos-programados.php" class="btn-secondary-link">
                                Volver a pagos programados
                            </a>
                        </div>
                    </section>

                </main>

                <?php include __DIR__ . '/../../includes/footer.php'; ?>

            </div>
        </div>

    </body>

    </html>

<?php
    exit;
}
