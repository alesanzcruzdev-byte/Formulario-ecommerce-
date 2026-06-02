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

function getRestEndpoint(string $entorno): string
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
            $clean[$key] = $value;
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
    $miObj = new RedsysAPI();

    foreach ($params as $key => $value) {
        if (is_array($value)) {
            $miObj->setParameter($key, $value);
        } else {
            $miObj->setParameter($key, (string)$value);
        }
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
            if (is_array($value)) {
                $miObj->setParameter($key, $value);
            } else {
                $miObj->setParameter($key, (string)$value);
            }
        }

        return [
            'Ds_SignatureVersion' => 'HMAC_SHA512_V2',
            'Ds_MerchantParameters' => $miObj->createMerchantParameters(),
            'Ds_Signature' => $miObj->createMerchantSignature($secretKey),
        ];
    }

    throw new RuntimeException('No se pudo generar firma SHA512.');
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

function decodeRedsysResponse(?array $responseJson): array
{
    if (!$responseJson || empty($responseJson['Ds_MerchantParameters'])) {
        return is_array($responseJson) ? $responseJson : [];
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

function resultStatusFromDecoded(array $decoded): array
{
    $dsResponse = $decoded['Ds_Response']
        ?? $decoded['DS_RESPONSE']
        ?? $decoded['errorCode']
        ?? null;

    if ($dsResponse === null) {
        $emv3ds = $decoded['Ds_EMV3DS'] ?? $decoded['DS_EMV3DS'] ?? [];
        $threeDSInfo = is_array($emv3ds) ? ($emv3ds['threeDSInfo'] ?? '') : '';

        if ($threeDSInfo === 'ChallengeRequest') {
            return [
                'status' => 'CHALLENGE',
                'result_code' => null,
                'result_text' => 'Autorización requiere challenge 3DS'
            ];
        }

        return [
            'status' => 'REST_RESPONSE',
            'result_code' => null,
            'result_text' => 'Respuesta REST recibida'
        ];
    }

    $code = str_pad((string)$dsResponse, 4, '0', STR_PAD_LEFT);

    if (ctype_digit($code) && (int)$code >= 0 && (int)$code <= 99) {
        return [
            'status' => 'OK',
            'result_code' => $code,
            'result_text' => 'Autorización REST correcta'
        ];
    }

    return [
        'status' => 'KO',
        'result_code' => $code,
        'result_text' => 'Autorización REST rechazada'
    ];
}

try {
    $input = json_decode(file_get_contents('php://input'), true);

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
        throw new RuntimeException('Los parámetros REST no tienen formato válido.');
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

    if (empty($params['Ds_Merchant_Pan']) && empty($params['Ds_Merchant_PAN']) && empty($params['Ds_Merchant_idOper'])) {
        throw new RuntimeException('Debes informar PAN o idOper para autorización REST.');
    }

    $params['Ds_Merchant_EMV3DS'] = $params['Ds_Merchant_EMV3DS'] ?? [
        'threeDSInfo' => 'AuthenticationData',
        'protocolVersion' => '2.2.0',
        'browserJavascriptEnabled' => 'true',
        'browserAcceptHeader' => $_SERVER['HTTP_ACCEPT'] ?? 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8,application/json',
        'browserUserAgent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'browserJavaEnabled' => 'false',
        'browserLanguage' => 'ES-es',
        'browserColorDepth' => '24',
        'browserScreenHeight' => '1080',
        'browserScreenWidth' => '1920',
        'browserTZ' => '-120',
        'threeDSCompInd' => 'N',
        'notificationURL' => BASE_URL . 'resultado/notificacion_redsys.php'
    ];

    $signedRequest = $signatureType === 'sha512'
        ? buildSignedRequestSha512($params, $secretKey)
        : buildSignedRequestSha256($params, $secretKey);

    $endpoint = getRestEndpoint($entorno);
    $response = callRedsysRest($endpoint, $signedRequest);
    $decoded = decodeRedsysResponse($response['json']);

    $result = resultStatusFromDecoded($decoded);

    $formulario = resolveFormulario($pdo);

    $amount = (int)($params['Ds_Merchant_Amount'] ?? 0);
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
            'rest_auth',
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

    $stmtHist->execute([
        'servicio_id' => $formulario['servicio_id'],
        'formulario_id' => $formulario['formulario_id'],
        'usuario_id' => $_SESSION['usuario_id'] ?? null,
        'env' => $entorno,
        'order_id' => $params['Ds_Merchant_Order'] ?? '',
        'merchant_code' => $params['Ds_Merchant_MerchantCode'] ?? null,
        'terminal' => $params['Ds_Merchant_Terminal'] ?? null,
        'transaction_type' => $params['Ds_Merchant_TransactionType'] ?? '0',
        'currency' => $params['Ds_Merchant_Currency'] ?? null,
        'amount' => $amount,
        'amount_display' => $amountDisplay,
        'signature_type' => $signatureType,
        'signature_version' => $signedRequest['Ds_SignatureVersion'],
        'status' => $result['status'],
        'result_code' => $result['result_code'],
        'result_text' => $result['result_text'],
        'request_json' => json_encode([
            'endpoint' => $endpoint,
            'merchant_params' => $params,
            'signed_request' => $signedRequest
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        'response_json' => json_encode([
            'raw' => $response,
            'decoded' => $decoded
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    ]);

    jsonResponse([
        'ok' => true,
        'historico_id' => (int)$pdo->lastInsertId(),
        'status' => $result['status'],
        'result_code' => $result['result_code'],
        'result_text' => $result['result_text'],
        'decoded' => $decoded,
        'response' => $response
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'ok' => false,
        'error' => $e->getMessage()
    ], 500);
}