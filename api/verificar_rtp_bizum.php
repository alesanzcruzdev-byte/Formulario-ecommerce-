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

function getRTPCheckEndpoint(string $entorno): string
{
    return $entorno === 'SIS'
        ? 'https://sis.redsys.es/sis/rest/RTP/checkRtpUsuario'
        : 'https://sis-t.redsys.es:25443/sis/rest/RTP/checkRtpUsuario';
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

try {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        jsonResponse(['error' => 'Solicitud inválida'], 400);
    }

    $merchantCode = (string)($input['Ds_Merchant_MerchantCode'] ?? '');
    $terminal = (string)($input['Ds_Merchant_Terminal'] ?? '');
    $order = (string)($input['Ds_Merchant_Order'] ?? '');
    $amount = (string)($input['Ds_Merchant_Amount'] ?? '');
    $bizumMobile = (string)($input['Ds_Merchant_Bizum_MobileNumber'] ?? '');
    $entorno = (string)($input['env'] ?? 'SIS-T');
    $signatureType = (string)($input['signature_type'] ?? 'sha256');
    $secretKey = (string)($input['secret'] ?? '');

    if (!$merchantCode || !$terminal || !$order || !$bizumMobile || !$secretKey) {
        jsonResponse(['error' => 'Faltan parámetros obligatorios'], 400);
    }

    $params = [
        'Ds_Merchant_MerchantCode' => $merchantCode,
        'Ds_Merchant_Terminal' => $terminal,
        'Ds_Merchant_Order' => $order,
        'Ds_Merchant_Bizum_MobileNumber' => $bizumMobile,
    ];

    if (!empty($amount)) {
        $params['Ds_Merchant_Amount'] = $amount;
    }

    $signedRequest = $signatureType === 'sha512'
        ? buildSignedRequestSha512($params, $secretKey)
        : buildSignedRequestSha256($params, $secretKey);

    $endpoint = getRTPCheckEndpoint($entorno);
    $response = callRedsysRest($endpoint, $signedRequest);

    if ($response['json'] === null) {
        jsonResponse([
            'error' => 'Respuesta inválida de Redsys',
            'http_code' => $response['http_code'],
            'raw' => $response['raw']
        ], 400);
    }

    jsonResponse([
        'success' => true,
        'rtp_response' => $response['json'],
        'request_sent' => $signedRequest,
    ]);
} catch (Exception $e) {
    jsonResponse([
        'error' => $e->getMessage(),
    ], 500);
}
