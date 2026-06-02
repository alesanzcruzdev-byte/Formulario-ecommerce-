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

function getRedirectionEndpoint(string $entorno): string
{
    return $entorno === 'SIS'
        ? 'https://sis.redsys.es/sis/realizarPago'
        : 'https://sis-t.redsys.es:25443/sis/realizarPago';
}

function buildMerchantParametersUrl(array $params, string $signatureVersion, string $signature): string
{
    return http_build_query([
        'Ds_SignatureVersion' => $signatureVersion,
        'Ds_MerchantParameters' => $params['Ds_MerchantParameters'],
        'Ds_Signature' => $signature,
    ], '', '&', PHP_QUERY_RFC3986);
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
    $consumerLanguage = (string)($input['Ds_Merchant_ConsumerLanguage'] ?? '001');
    $urlOk = (string)($input['Ds_Merchant_UrlOk'] ?? '');
    $urlKo = (string)($input['Ds_Merchant_UrlKo'] ?? '');
    $entorno = (string)($input['env'] ?? 'SIS-T');
    $signatureType = (string)($input['signature_type'] ?? 'sha256');
    $secretKey = (string)($input['secret'] ?? '');

    if (!$merchantCode || !$terminal || !$order || !$amount || !$merchantUrl || !$secretKey) {
        jsonResponse(['error' => 'Faltan parámetros obligatorios'], 400);
    }

    $params = [
        'Ds_Merchant_MerchantCode' => $merchantCode,
        'Ds_Merchant_Terminal' => $terminal,
        'Ds_Merchant_Order' => $order,
        'Ds_Merchant_Amount' => $amount,
        'Ds_Merchant_Currency' => $currency,
        'Ds_Merchant_TransactionType' => $transactionType,
        'Ds_Merchant_PayMethods' => 'z',
        'Ds_Merchant_MerchantURL' => $merchantUrl,
        'Ds_Merchant_ConsumerLanguage' => $consumerLanguage,
    ];

    if (!empty($bizumMobile)) {
        $params['Ds_Merchant_Bizum_MobileNumber'] = $bizumMobile;
    }

    if (!empty($urlOk)) {
        $params['Ds_Merchant_UrlOk'] = $urlOk;
    }

    if (!empty($urlKo)) {
        $params['Ds_Merchant_UrlKo'] = $urlKo;
    }

    $signedRequest = $signatureType === 'sha512'
        ? buildSignedRequestSha512($params, $secretKey)
        : buildSignedRequestSha256($params, $secretKey);

    $endpoint = getRedirectionEndpoint($entorno);
    $redirectUrl = $endpoint . '?' . buildMerchantParametersUrl(
        $signedRequest,
        $signedRequest['Ds_SignatureVersion'],
        $signedRequest['Ds_Signature']
    );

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
            'bizum_redireccion',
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
        'status' => 'REDIRECCION',
        'result_code' => '',
        'result_text' => 'Esperando respuesta del cliente en redirección Bizum',
        'request_json' => json_encode($params, JSON_UNESCAPED_UNICODE),
        'response_json' => json_encode(['redirect_url' => $redirectUrl], JSON_UNESCAPED_UNICODE),
    ]);

    jsonResponse([
        'success' => true,
        'redirect_url' => $redirectUrl,
        'endpoint' => $endpoint,
    ]);
} catch (Exception $e) {
    jsonResponse([
        'error' => $e->getMessage(),
    ], 500);
}
