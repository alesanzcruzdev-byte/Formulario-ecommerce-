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

/**
 * Ajuste conservador:
 * Intentamos usar la librería SHA512 si expone funciones/clases para firma de fichero.
 * Si los nombres no coinciden, necesitaremos revisar signature.php/utils.php.
 */
function calcularFirmaFichero(string $merchantKeyB64, string $order, string $operationRecord): string
{
    require_once __DIR__ . '/../libs/redsys/signatureUtils512/utils.php';
    require_once __DIR__ . '/../libs/redsys/signatureUtils512/signature.php';

    /*
        Caso 1: función específica frecuente en algunas adaptaciones.
        Si tu librería tiene una función con este nombre, se usará directamente.
    */
    if (function_exists('createFileSignature')) {
        return createFileSignature($merchantKeyB64, $order, $operationRecord);
    }

    /*
        Caso 2: función antigua del proyecto previo.
        Algunos proyectos usan generateFileSignature.
    */
    if (function_exists('generateFileSignature')) {
        return generateFileSignature($merchantKeyB64, $order, $operationRecord);
    }

    /*
        Caso 3: clase auxiliar.
        Si tu librería expone una clase Signature o SignatureUtils, intentamos patrones comunes.
    */
    if (class_exists('Signature')) {
        $signature = new Signature();

        if (method_exists($signature, 'createFileSignature')) {
            return $signature->createFileSignature($merchantKeyB64, $order, $operationRecord);
        }

        if (method_exists($signature, 'generateFileSignature')) {
            return $signature->generateFileSignature($merchantKeyB64, $order, $operationRecord);
        }
    }

    if (class_exists('SignatureUtils')) {
        $signatureUtils = new SignatureUtils();

        if (method_exists($signatureUtils, 'createFileSignature')) {
            return $signatureUtils->createFileSignature($merchantKeyB64, $order, $operationRecord);
        }

        if (method_exists($signatureUtils, 'generateFileSignature')) {
            return $signatureUtils->generateFileSignature($merchantKeyB64, $order, $operationRecord);
        }
    }

    throw new RuntimeException(
        'No se encontró una función compatible para calcular firma de fichero. Hay que revisar signature.php y utils.php.'
    );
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

    $merchantKeyB64 = trim($input['merchantKeyB64'] ?? '');
    $order = trim($input['order'] ?? '');
    $operationRecord = trim($input['operationRecord'] ?? '');

    if ($merchantKeyB64 === '') {
        jsonResponse([
            'ok' => false,
            'error' => 'La clave de comercio Base64 es obligatoria.'
        ], 400);
    }

    if ($order === '') {
        jsonResponse([
            'ok' => false,
            'error' => 'El número de pedido es obligatorio.'
        ], 400);
    }

    if ($operationRecord === '') {
        jsonResponse([
            'ok' => false,
            'error' => 'El registro Operación es obligatorio.'
        ], 400);
    }

    $signature = calcularFirmaFichero($merchantKeyB64, $order, $operationRecord);

    jsonResponse([
        'ok' => true,
        'signature' => $signature
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'ok' => false,
        'error' => $e->getMessage()
    ], 500);
}