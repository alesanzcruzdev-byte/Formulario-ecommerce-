<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../libs/redsys/apiRedsys.php';

requireLogin();

header('Content-Type: application/json; charset=utf-8');

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function usuarioPuedeAccederServicio(PDO $pdo, int $servicioId): bool
{
    if (($_SESSION['usuario_rol'] ?? '') === 'admin') {
        return true;
    }

    $stmt = $pdo->prepare("
        SELECT id
        FROM usuario_servicio
        WHERE usuario_id = :usuario_id
        AND servicio_id = :servicio_id
        LIMIT 1
    ");

    $stmt->execute([
        'usuario_id' => (int)$_SESSION['usuario_id'],
        'servicio_id' => $servicioId
    ]);

    return (bool)$stmt->fetch();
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

function buildSignedRefundRequest(array $params, string $secretKey): array
{
    if (!class_exists('RedsysAPI')) {
        throw new RuntimeException('No se encontró la clase RedsysAPI.');
    }

    $miObj = new RedsysAPI();

    foreach ($params as $key => $value) {
        $miObj->setParameter($key, (string)$value);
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

try {
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);

    if (!is_array($input)) {
        jsonResponse([
            'ok' => false,
            'error' => 'JSON de entrada no válido.'
        ], 400);
    }

    $operationId = (int)($input['operation_id'] ?? 0);
    $refundType = trim($input['refund_type'] ?? 'total');
    $refundAmountInput = $input['refund_amount'] ?? null;

    if ($operationId <= 0) {
        jsonResponse([
            'ok' => false,
            'error' => 'Operación original no informada.'
        ], 400);
    }

    if (!in_array($refundType, ['total', 'partial'], true)) {
        jsonResponse([
            'ok' => false,
            'error' => 'Tipo de devolución no válido.'
        ], 400);
    }

    $stmt = $pdo->prepare("
        SELECT *
        FROM historico_operaciones
        WHERE id = :id
        LIMIT 1
    ");

    $stmt->execute([
        'id' => $operationId
    ]);

    $original = $stmt->fetch();

    if (!$original) {
        jsonResponse([
            'ok' => false,
            'error' => 'No se encontró la operación original.'
        ], 404);
    }

    if (!usuarioPuedeAccederServicio($pdo, (int)$original['servicio_id'])) {
        jsonResponse([
            'ok' => false,
            'error' => 'No tienes permiso para devolver esta operación.'
        ], 403);
    }

    if (strtoupper((string)$original['status']) !== 'OK') {
        jsonResponse([
            'ok' => false,
            'error' => 'Solo se pueden devolver operaciones con estado OK.'
        ], 400);
    }

    if ((string)$original['transaction_type'] !== '0') {
        jsonResponse([
            'ok' => false,
            'error' => 'Solo se permite devolución sobre operaciones de autorización/pago.'
        ], 400);
    }

    $originalAmount = (int)$original['amount'];

    if ($originalAmount <= 0) {
        jsonResponse([
            'ok' => false,
            'error' => 'La operación original no tiene importe válido.'
        ], 400);
    }

    $refundAmount = $refundType === 'total'
        ? $originalAmount
        : (int)$refundAmountInput;

    if ($refundAmount <= 0) {
        jsonResponse([
            'ok' => false,
            'error' => 'Importe de devolución no válido.'
        ], 400);
    }

    if ($refundAmount > $originalAmount) {
        jsonResponse([
            'ok' => false,
            'error' => 'La devolución no puede superar el importe original.'
        ], 400);
    }

    $stmtRefunded = $pdo->prepare("
        SELECT COALESCE(SUM(amount), 0) AS total_refunded
        FROM historico_operaciones
        WHERE parent_operation_id = :parent_operation_id
        AND action = 'rest_refund'
        AND status = 'OK'
    ");

    $stmtRefunded->execute([
        'parent_operation_id' => $operationId
    ]);

    $alreadyRefunded = (int)($stmtRefunded->fetch()['total_refunded'] ?? 0);
    $pendingAmount = $originalAmount - $alreadyRefunded;

    if ($refundAmount > $pendingAmount) {
        jsonResponse([
            'ok' => false,
            'error' => 'El importe supera el pendiente de devolver. Pendiente: ' . number_format($pendingAmount / 100, 2, ',', '.') . ' €.'
        ], 400);
    }

    $secretKey = resolveSecretFromTemplate(
        $pdo,
        (string)$original['merchant_code'],
        (string)$original['terminal'],
        (string)$original['env']
    );

    if (!$secretKey) {
        jsonResponse([
            'ok' => false,
            'error' => 'No se encontró contraseña de comercio para el FUC, terminal y entorno de la operación original.'
        ], 400);
    }

    $refundParams = [
        'Ds_Merchant_Order' => (string)$original['order_id'],
        'Ds_Merchant_MerchantCode' => (string)$original['merchant_code'],
        'Ds_Merchant_Terminal' => (string)$original['terminal'],
        'Ds_Merchant_TransactionType' => '3',
        'Ds_Merchant_Currency' => (string)$original['currency'],
        'Ds_Merchant_Amount' => (string)$refundAmount,
    ];

    $endpoint = getRestEndpoint((string)$original['env']);
    $signedRequest = buildSignedRefundRequest($refundParams, $secretKey);
    $response = callRedsysRest($endpoint, $signedRequest);
    $decodedResponse = decodeRedsysResponse($response['json']);

    $dsResponse = $decodedResponse['Ds_Response']
        ?? $decodedResponse['DS_RESPONSE']
        ?? ($response['json']['errorCode'] ?? null);

    $status = 'REST_RESPONSE';
    $resultText = 'Respuesta de devolución recibida';

    if ($dsResponse !== null) {
        $dsResponse = (string)$dsResponse;

        if ($dsResponse === '0900') {
            $status = 'OK';
            $resultText = 'Devolución realizada correctamente';
        } else {
            $status = 'KO';
            $resultText = 'Devolución rechazada';
        }
    }

    $amountDisplay = number_format($refundAmount / 100, 2, ',', '.') . ' €';

    $stmtInsert = $pdo->prepare("
        INSERT INTO historico_operaciones (
            parent_operation_id,
            servicio_id,
            formulario_id,
            usuario_id,
            env,
            action,
            refund_type,
            order_id,
            merchant_code,
            terminal,
            transaction_type,
            currency,
            amount,
            amount_display,
            refunded_amount,
            signature_type,
            signature_version,
            status,
            result_code,
            result_text,
            request_json,
            response_json
        ) VALUES (
            :parent_operation_id,
            :servicio_id,
            :formulario_id,
            :usuario_id,
            :env,
            'rest_refund',
            :refund_type,
            :order_id,
            :merchant_code,
            :terminal,
            '3',
            :currency,
            :amount,
            :amount_display,
            :refunded_amount,
            'sha256',
            :signature_version,
            :status,
            :result_code,
            :result_text,
            :request_json,
            :response_json
        )
    ");

    $stmtInsert->execute([
        'parent_operation_id' => $operationId,
        'servicio_id' => (int)$original['servicio_id'],
        'formulario_id' => $original['formulario_id'] ? (int)$original['formulario_id'] : null,
        'usuario_id' => $_SESSION['usuario_id'] ?? null,
        'env' => (string)$original['env'],
        'refund_type' => $refundType,
        'order_id' => (string)$original['order_id'],
        'merchant_code' => (string)$original['merchant_code'],
        'terminal' => (string)$original['terminal'],
        'currency' => (string)$original['currency'],
        'amount' => $refundAmount,
        'amount_display' => $amountDisplay,
        'refunded_amount' => $refundAmount,
        'signature_version' => $signedRequest['Ds_SignatureVersion'],
        'status' => $status,
        'result_code' => $dsResponse,
        'result_text' => $resultText,
        'request_json' => json_encode([
            'endpoint' => $endpoint,
            'merchant_params' => $refundParams,
            'signed_request' => $signedRequest,
            'original_operation_id' => $operationId,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        'response_json' => json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    ]);

    jsonResponse([
        'ok' => true,
        'refund_operation_id' => (int)$pdo->lastInsertId(),
        'status' => $status,
        'result_code' => $dsResponse,
        'result_text' => $resultText,
        'response' => $response,
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'ok' => false,
        'error' => $e->getMessage()
    ], 500);
}