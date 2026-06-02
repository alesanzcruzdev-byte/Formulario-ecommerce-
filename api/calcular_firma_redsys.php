<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();

header('Content-Type: application/json; charset=utf-8');

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function decodeMerchantParameters(string $merchantParameters): array
{
    $decoded = base64_decode(strtr($merchantParameters, '-_', '+/'), true);

    if ($decoded === false) {
        $decoded = base64_decode($merchantParameters, true);
    }

    if ($decoded === false) {
        throw new RuntimeException('MerchantParameters no es un Base64 válido.');
    }

    $json = json_decode($decoded, true);

    if (!is_array($json)) {
        throw new RuntimeException('MerchantParameters decodifica, pero no contiene un JSON válido.');
    }

    return $json;
}

function generarFirmaSha256DesdeMp(string $merchantParameters, string $secret): string
{
    require_once __DIR__ . '/../libs/redsys/apiRedsys.php';

    if (!class_exists('RedsysAPI')) {
        throw new RuntimeException('No se encontró la clase RedsysAPI.');
    }

    $params = decodeMerchantParameters($merchantParameters);

    $api = new RedsysAPI();

    foreach ($params as $key => $value) {
        if (is_scalar($value)) {
            $api->setParameter($key, (string)$value);
        }
    }

    return $api->createMerchantSignature($secret);
}

function generarFirmaSha512DesdeMp(string $merchantParameters, string $secret): string
{
    require_once __DIR__ . '/../libs/redsys/signatureUtils512/utils.php';
    require_once __DIR__ . '/../libs/redsys/signatureUtils512/signature.php';

    /*
        Esta parte depende del contenido exacto de tu librería SHA512.
        Primero intentamos usar RedsysAPI si esa librería la declara.
    */

    if (class_exists('RedsysAPI')) {
        $params = decodeMerchantParameters($merchantParameters);

        $api = new RedsysAPI();

        foreach ($params as $key => $value) {
            if (is_scalar($value)) {
                $api->setParameter($key, (string)$value);
            }
        }

        if (method_exists($api, 'createMerchantSignature')) {
            return $api->createMerchantSignature($secret);
        }
    }

    if (function_exists('createMerchantSignature')) {
        return createMerchantSignature($secret, $merchantParameters);
    }

    throw new RuntimeException('No se pudo calcular la firma SHA512 con la librería actual. Hay que revisar signature.php y utils.php.');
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

    $secret = trim($input['secret'] ?? '');
    $merchantParameters = trim($input['merchantParameters'] ?? '');
    $signatureType = trim($input['signatureType'] ?? 'sha256');

    if ($secret === '') {
        jsonResponse([
            'ok' => false,
            'error' => 'La contraseña de comercio es obligatoria.'
        ], 400);
    }

    if ($merchantParameters === '') {
        jsonResponse([
            'ok' => false,
            'error' => 'MerchantParameters es obligatorio.'
        ], 400);
    }

    if ($signatureType === 'sha512') {
        $signature = generarFirmaSha512DesdeMp($merchantParameters, $secret);
        $version = 'HMAC_SHA512_V2';
    } else {
        $signature = generarFirmaSha256DesdeMp($merchantParameters, $secret);
        $version = 'HMAC_SHA256_V1';
    }

    jsonResponse([
        'ok' => true,
        'signature' => $signature,
        'signatureVersion' => $version
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'ok' => false,
        'error' => $e->getMessage()
    ], 500);
}