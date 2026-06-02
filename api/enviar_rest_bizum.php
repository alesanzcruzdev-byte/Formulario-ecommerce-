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
        'ruta' => 'formularios/Redsys/bizum.php'
    ]);

    $formulario = $stmt->fetch();

    if (!$formulario) {
        $stmt = $pdo->prepare("
            SELECT id, servicio_id
            FROM formularios
            WHERE ruta LIKE '%bizum%'
            LIMIT 1
        ");
        $stmt->execute();
        $formulario = $stmt->fetch();
    }

    return $formulario ?? ['id' => 0, 'servicio_id' => 1];
}

try {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        jsonResponse(['error' => 'Solicitud inválida'], 400);
    }

    $merchantCode = (string)($input['Ds_Merchant_MerchantCode'] ?? '');
    $terminal = (string)($input['Ds_Merchant_Terminal'] ?? '');
    $order = (string)($input['Ds_Merchant_Order'] ?? '');
    $amount = (string)($input['Ds_Merchant_Amount'] ?? '');
    $currency = (string)($input['Ds_Merchant_Currency'] ?? '978');
    $transactionType = (string)($input['Ds_Merchant_TransactionType'] ?? '0');
    $bizumMobile = (string)($input['Ds_Merchant_Bizum_MobileNumber'] ?? '');
    $merchantUrl = (string)($input['Ds_Merchant_MerchantURL'] ?? '');
    $entorno = (string)($input['env'] ?? 'SIS-T');
    $signatureType = (string)($input['signature_type'] ?? 'sha256');
    $secretKey = (string)($input['secret'] ?? '');

    if (!$merchantCode || !$terminal || !$order || !$amount || !$bizumMobile || !$merchantUrl || !$secretKey) {
        jsonResponse(['error' => 'Faltan parámetros obligatorios'], 400);
    }

    $params = [
        'Ds_Merchant_MerchantCode' => $merchantCode,
        'Ds_Merchant_Terminal' => $terminal,
        'Ds_Merchant_Order' => $order,
        'Ds_Merchant_Amount' => $amount,
        'Ds_Merchant_Currency' => $currency,
        'Ds_Merchant_TransactionType' => $transactionType,
        'Ds_Merchant_Bizum_MobileNumber' => $bizumMobile,
        'Ds_Merchant_PayMethods' => 'z',
        'Ds_Merchant_MerchantURL' => $merchantUrl,
    ];

    $signedRequest = $signatureType === 'sha512'
        ? buildSignedRequestSha512($params, $secretKey)
        : buildSignedRequestSha256($params, $secretKey);

    $endpoint = getRestEndpoint($entorno);
    $response = callRedsysRest($endpoint, $signedRequest);

    if ($response['json'] === null) {
        jsonResponse([
            'error' => 'Respuesta inválida de Redsys',
            'http_code' => $response['http_code'],
            'raw' => $response['raw']
        ], 400);
    }

    $intAmount = (int)$amount;
    $amountDisplay = number_format($intAmount / 100, 2, ',', '.') . ' €';

    $formulario = resolveFormulario($pdo);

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
            'bizum_rest',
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

    $status = 'PENDING';
    $resultCode = $response['json']['Ds_Response'] ?? '';
    $resultText = $response['json']['Ds_RtpDescription'] ?? '';

    if ($resultCode === '0000') {
        $status = 'OK';
    } elseif ($resultCode === '9998') {
        $status = 'WAITING_AUTH';
    } elseif ($resultCode !== '') {
        $status = 'KO';
    }

    $stmtHist->execute([
        'servicio_id' => (int)$formulario['servicio_id'],
        'formulario_id' => (int)$formulario['id'],
        'usuario_id' => (int)$_SESSION['usuario_id'],
        'env' => $entorno === 'SIS' ? 'PRODUCCION' : 'PRUEBAS',
        'order_id' => $order,
        'merchant_code' => $merchantCode,
        'terminal' => $terminal,
        'transaction_type' => $transactionType,
        'currency' => $currency,
        'amount' => $intAmount,
        'amount_display' => $amountDisplay,
        'signature_type' => strtoupper($signatureType),
        'signature_version' => $signedRequest['Ds_SignatureVersion'],
        'status' => $status,
        'result_code' => $resultCode,
        'result_text' => $resultText,
        'request_json' => json_encode($params, JSON_UNESCAPED_UNICODE),
        'response_json' => json_encode($response['json'], JSON_UNESCAPED_UNICODE),
    ]);

    jsonResponse([
        'success' => true,
        'response' => $response['json'],
        'status' => $status,
    ]);
} catch (Exception $e) {
    jsonResponse([
        'error' => $e->getMessage(),
    ], 500);
}
