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

function getPaygoldEndpoint(string $entorno): string
{
    return $entorno === 'SIS'
        ? 'https://sis.redsys.es/sis/rest/trataPeticionREST'
        : 'https://sis-t.redsys.es:25443/sis/rest/trataPeticionREST';
}

function normalizeMerchantParams(array $params): array
{
    $clean = [];

    foreach ($params as $key => $value) {
        $key = trim((string)$key);

        if ($key === '') {
            continue;
        }

        if (is_array($value)) {
            continue;
        }

        $value = trim((string)$value);

        if ($value !== '') {
            $clean[$key] = $value;
        }
    }

    return $clean;
}

function buildSignedRequestSha256(array $params, string $secretKey): array
{
    if (!class_exists('RedsysAPI')) {
        throw new RuntimeException('No se encontró la clase RedsysAPI.');
    }

    $miObj = new RedsysAPI();

    foreach ($params as $key => $value) {
        $miObj->setParameter($key, $value);
    }

    return [
        'Ds_SignatureVersion' => 'HMAC_SHA256_V1',
        'Ds_MerchantParameters' => $miObj->createMerchantParameters(),
        'Ds_Signature' => $miObj->createMerchantSignature($secretKey),
    ];
}

function buildSignedRequestSha512(array $params, string $secretKey): array
{
    require_once __DIR__ . '/../libs/redsys/signatureUtils512/utils.php';
    require_once __DIR__ . '/../libs/redsys/signatureUtils512/signature.php';

    if (class_exists('RedsysAPI')) {
        $miObj = new RedsysAPI();

        foreach ($params as $key => $value) {
            $miObj->setParameter($key, $value);
        }

        if (method_exists($miObj, 'createMerchantParameters') && method_exists($miObj, 'createMerchantSignature')) {
            return [
                'Ds_SignatureVersion' => 'HMAC_SHA512_V2',
                'Ds_MerchantParameters' => $miObj->createMerchantParameters(),
                'Ds_Signature' => $miObj->createMerchantSignature($secretKey),
            ];
        }
    }

    if (function_exists('createMerchantParameters') && function_exists('createMerchantSignature')) {
        $merchantParameters = createMerchantParameters($params);

        return [
            'Ds_SignatureVersion' => 'HMAC_SHA512_V2',
            'Ds_MerchantParameters' => $merchantParameters,
            'Ds_Signature' => createMerchantSignature($secretKey, $merchantParameters),
        ];
    }

    throw new RuntimeException('No se pudo generar la firma SHA512 con la librería disponible.');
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
        'ruta' => 'formularios/Redsys/paygold.php'
    ]);

    $formulario = $stmt->fetch();

    return [
        'formulario_id' => $formulario ? (int)$formulario['id'] : null,
        'servicio_id' => $formulario ? (int)$formulario['servicio_id'] : 1,
    ];
}

function extractPaygoldData(array $response): array
{
    $json = $response['json'] ?? [];

    if (!is_array($json)) {
        return [];
    }

    return $json;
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

    $entorno = trim($input['entorno'] ?? 'SIS-T');
    $signatureType = trim($input['signature_type'] ?? 'sha256');
    $secretKey = trim($input['secret_key'] ?? '');
    $params = $input['merchant_params'] ?? [];

    if (!is_array($params)) {
        throw new RuntimeException('Los parámetros PayGold no tienen formato válido.');
    }

    $params = normalizeMerchantParams($params);

    if ($secretKey === '') {
        throw new RuntimeException('Falta contraseña de comercio.');
    }

    $required = [
        'Ds_Merchant_MerchantCode',
        'Ds_Merchant_Terminal',
        'Ds_Merchant_TransactionType',
        'Ds_Merchant_Order',
        'Ds_Merchant_Amount',
        'Ds_Merchant_Currency',
    ];

    foreach ($required as $field) {
        if (empty($params[$field])) {
            throw new RuntimeException('Falta el campo obligatorio ' . $field);
        }
    }

    if ($params['Ds_Merchant_TransactionType'] !== 'F') {
        throw new RuntimeException('PayGold debe enviarse con Ds_Merchant_TransactionType = F.');
    }

    if (!preg_match('/^[0-9A-Za-z]{1,12}$/', (string)$params['Ds_Merchant_Order'])) {
        throw new RuntimeException('El pedido debe tener máximo 12 caracteres alfanuméricos.');
    }

    if (!preg_match('/^\d+$/', (string)$params['Ds_Merchant_Amount'])) {
        throw new RuntimeException('El importe debe enviarse en céntimos.');
    }

    $signedRequest = $signatureType === 'sha512'
        ? buildSignedRequestSha512($params, $secretKey)
        : buildSignedRequestSha256($params, $secretKey);

    $endpoint = getPaygoldEndpoint($entorno);
    $response = callRedsysRest($endpoint, $signedRequest);
    $responseData = extractPaygoldData($response);

    $urlPago = $responseData['Ds_UrlPago2Fases']
        ?? $responseData['DS_URLPAGO2FASES']
        ?? null;

    $resultCode = $responseData['Ds_Response']
        ?? $responseData['DS_RESPONSE']
        ?? ($responseData['errorCode'] ?? null);

    $status = $urlPago ? 'REST_RESPONSE' : 'KO';
    $resultText = $urlPago
        ? 'Link PayGold generado'
        : 'Respuesta PayGold recibida sin URL de pago';

    $formulario = resolveFormulario($pdo);

    $amount = (int)$params['Ds_Merchant_Amount'];
    $amountDisplay = number_format($amount / 100, 2, ',', '.') . ' €';

    $stmtHist = $pdo->prepare("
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
            'paygold_rest',
            :order_id,
            :merchant_code,
            :terminal,
            'F',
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

    $stmtHist->execute([
        'servicio_id' => $formulario['servicio_id'],
        'formulario_id' => $formulario['formulario_id'],
        'usuario_id' => $_SESSION['usuario_id'] ?? null,
        'env' => $entorno,
        'order_id' => $params['Ds_Merchant_Order'] ?? '',
        'merchant_code' => $params['Ds_Merchant_MerchantCode'] ?? null,
        'terminal' => $params['Ds_Merchant_Terminal'] ?? null,
        'currency' => $params['Ds_Merchant_Currency'] ?? null,
        'amount' => $amount,
        'amount_display' => $amountDisplay,
        'signature_type' => $signatureType,
        'signature_version' => $signedRequest['Ds_SignatureVersion'],
        'status' => $status,
        'result_code' => $resultCode,
        'result_text' => $resultText,
        'request_json' => json_encode([
            'endpoint' => $endpoint,
            'merchant_params' => $params,
            'signed_request' => $signedRequest,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        'response_json' => json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    ]);

    jsonResponse([
        'ok' => true,
        'historico_id' => (int)$pdo->lastInsertId(),
        'status' => $status,
        'result_code' => $resultCode,
        'result_text' => $resultText,
        'response_data' => $responseData,
        'response' => $response,
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'ok' => false,
        'error' => $e->getMessage()
    ], 500);
}