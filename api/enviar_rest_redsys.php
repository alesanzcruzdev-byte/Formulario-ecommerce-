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



function getRestEndpoint(string $entorno, string $step): string
{
    $isReal = $entorno === 'SIS';

    if ($step === 'init') {
        return $isReal
            ? 'https://sis.redsys.es/sis/rest/iniciaPeticionREST'
            : 'https://sis-t.redsys.es:25443/sis/rest/iniciaPeticionREST';
    }

    if (in_array($step, ['auth', 'confirm'], true)) {
        return $isReal
            ? 'https://sis.redsys.es/sis/rest/trataPeticionREST'
            : 'https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST';
    }

    throw new RuntimeException('Este paso no se envía por REST directo desde backend.');
}

function normalizeMerchantParams(array $params): array
{
    $clean = [];

    foreach ($params as $key => $value) {
        if (is_array($value)) {
            $nested = normalizeMerchantParams($value);

            if (!empty($nested)) {
                $clean[$key] = $nested;
            }

            continue;
        }

        $value = trim((string)$value);

        if ($value !== '') {
            $clean[$key] = $value;
        }
    }

    return $clean;
}

function buildSignedRestRequest(array $params, string $secretKey): array
{
    if (!class_exists('RedsysAPI')) {
        throw new RuntimeException('No se encontró la clase RedsysAPI.');
    }

    $params = normalizeMerchantParams($params);

    if (empty($params['Ds_Merchant_Order'])) {
        throw new RuntimeException('Falta Ds_Merchant_Order.');
    }

    $miObj = new RedsysAPI();

    foreach ($params as $key => $value) {
        if (is_array($value)) {
            $miObj->setParameter($key, json_encode($value, JSON_UNESCAPED_UNICODE));
        } else {
            $miObj->setParameter($key, (string)$value);
        }
    }

    $merchantParameters = $miObj->createMerchantParameters();
    $signature = $miObj->createMerchantSignature($secretKey);

    return [
        'Ds_SignatureVersion' => 'HMAC_SHA256_V1',
        'Ds_MerchantParameters' => $merchantParameters,
        'Ds_Signature' => $signature,
    ];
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

function resolveFormulario(PDO $pdo): array
{
    $stmt = $pdo->prepare("
        SELECT id, servicio_id
        FROM formularios
        WHERE ruta = :ruta
        LIMIT 1
    ");

    $stmt->execute([
        'ruta' => 'formularios/Redsys/rest.php'
    ]);

    $formulario = $stmt->fetch();

    return [
        'formulario_id' => $formulario ? (int)$formulario['id'] : null,
        'servicio_id' => $formulario ? (int)$formulario['servicio_id'] : 1,
    ];
}

function determineStatus(?array $responseJson, int $httpCode): array
{
    if ($httpCode < 200 || $httpCode >= 300) {
        return ['ERROR', (string)$httpCode, 'Error HTTP al conectar con Redsys'];
    }

    if (!$responseJson) {
        return ['REST_RESPONSE', null, 'Respuesta REST recibida'];
    }

    $decodedParams = null;

    if (!empty($responseJson['Ds_MerchantParameters'])) {
        $b64 = strtr($responseJson['Ds_MerchantParameters'], '-_', '+/');
        $padding = strlen($b64) % 4;

        if ($padding > 0) {
            $b64 .= str_repeat('=', 4 - $padding);
        }

        $plain = base64_decode($b64, true);

        if ($plain !== false) {
            $decodedParams = json_decode($plain, true);
        }
    }

    $responseCode = null;

    if (is_array($decodedParams)) {
        $responseCode = $decodedParams['Ds_Response']
            ?? $decodedParams['DS_RESPONSE']
            ?? null;
    }

    if ($responseCode !== null) {
        $responseCode = (string)$responseCode;

        if (preg_match('/^\d+$/', $responseCode) && (int)$responseCode >= 0 && (int)$responseCode <= 99) {
            return ['OK', $responseCode, 'Operación autorizada'];
        }

        return ['KO', $responseCode, 'Operación denegada'];
    }

    return ['REST_RESPONSE', null, 'Respuesta REST recibida'];
}

function insertHistory(
    PDO $pdo,
    int $servicioId,
    ?int $formularioId,
    string $entorno,
    string $step,
    array $params,
    array $signedRequest,
    string $endpoint,
    ?array $response,
    array $statusData,
    string $signatureType
): int {
    [$status, $resultCode, $resultText] = $statusData;

    $amount = isset($params['Ds_Merchant_Amount']) ? (int)$params['Ds_Merchant_Amount'] : null;
    $amountDisplay = $amount !== null ? number_format($amount / 100, 2, ',', '.') . ' €' : null;

    $stmt = $pdo->prepare("
        INSERT INTO historico_operaciones (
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
            :servicio_id,
            :formulario_id,
            :usuario_id,
            :env,
            :action,
            :order_id,
            :merchant_code,
            :terminal,
            :transaction_type,
            :currency,
            :amount,
            :amount_display,
            :signature_type,
            :signature_version,
            :status,
            :result_code,
            :result_text,
            :request_json,
            :response_json
        )
    ");

    $stmt->execute([
        'servicio_id' => $servicioId,
        'formulario_id' => $formularioId,
        'usuario_id' => $_SESSION['usuario_id'] ?? null,
        'env' => $entorno,
        'action' => 'rest_' . $step,
        'order_id' => $params['Ds_Merchant_Order'] ?? '',
        'merchant_code' => $params['Ds_Merchant_MerchantCode'] ?? null,
        'terminal' => $params['Ds_Merchant_Terminal'] ?? null,
        'transaction_type' => $params['Ds_Merchant_TransactionType'] ?? null,
        'currency' => $params['Ds_Merchant_Currency'] ?? null,
        'amount' => $amount,
        'amount_display' => $amountDisplay,
        'signature_type' => $signatureType,
        'signature_version' => $signedRequest['Ds_SignatureVersion'] ?? null,
        'status' => $status,
        'result_code' => $resultCode,
        'result_text' => $resultText,
        'request_json' => json_encode([
            'endpoint' => $endpoint,
            'merchant_params' => $params,
            'signed_request' => $signedRequest,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        'response_json' => $response ? json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : null,
    ]);

    return (int)$pdo->lastInsertId();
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

    $step = trim($input['step'] ?? 'init');
    $entorno = trim($input['entorno'] ?? 'SIS-T');
    $secretKey = trim($input['secretKey'] ?? '');
    $signatureType = 'sha256';
    $payload = $input['payload'] ?? [];

    if (!is_array($payload)) {
        jsonResponse([
            'ok' => false,
            'error' => 'Payload REST no válido.'
        ], 400);
    }

    if ($secretKey === '') {
        jsonResponse([
            'ok' => false,
            'error' => 'Falta la contraseña de comercio.'
        ], 400);
    }

    if (!in_array($step, ['init', 'auth', 'confirm'], true)) {
        jsonResponse([
            'ok' => false,
            'error' => 'Este paso no se envía por REST desde backend. 3DSMethod y Challenge requieren navegación/formulario contra el emisor.'
        ], 400);
    }

    $endpoint = getRestEndpoint($entorno, $step);

    $signedRequest = buildSignedRestRequest($payload, $secretKey);

    $response = callRedsysRest($endpoint, $signedRequest);

    $formInfo = resolveFormulario($pdo);
    $statusData = determineStatus($response['json'], $response['http_code']);

    $historyId = insertHistory(
        $pdo,
        $formInfo['servicio_id'],
        $formInfo['formulario_id'],
        $entorno,
        $step,
        normalizeMerchantParams($payload),
        $signedRequest,
        $endpoint,
        $response,
        $statusData,
        'sha256'
    );

    jsonResponse([
        'ok' => true,
        'history_id' => $historyId,
        'endpoint' => $endpoint,
        'signed_request' => $signedRequest,
        'response' => $response,
        'status' => [
            'code' => $statusData[0],
            'result_code' => $statusData[1],
            'text' => $statusData[2],
        ],
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'ok' => false,
        'error' => $e->getMessage()
    ], 500);
}
