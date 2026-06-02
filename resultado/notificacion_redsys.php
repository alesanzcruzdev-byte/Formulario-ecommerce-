<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../libs/redsys/apiRedsys.php';

header('Content-Type: text/plain; charset=utf-8');

function escribirLogRedsys(string $contenido): void
{
    $dir = __DIR__ . '/../logs';

    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    file_put_contents(
        $dir . '/notificacion_redsys.log',
        '[' . date('Y-m-d H:i:s') . '] ' . $contenido . PHP_EOL,
        FILE_APPEND
    );
}

function base64UrlDecodeFlexible(string $value): string
{
    $data = strtr($value, '-_', '+/');
    $padding = strlen($data) % 4;

    if ($padding > 0) {
        $data .= str_repeat('=', 4 - $padding);
    }

    $decoded = base64_decode($data, true);

    if ($decoded === false) {
        throw new RuntimeException('No se pudo decodificar Ds_MerchantParameters.');
    }

    return $decoded;
}

function normalizarFirmaRedsys(string $firma): string
{
    return rtrim(strtr(trim($firma), '+/', '-_'), '=');
}

function validarFirmaSha512Respuesta(string $secret, string $merchantParameters, string $order, string $firmaRecibida): bool
{
    $utilsPath = __DIR__ . '/../libs/redsys/signatureUtils512/utils.php';
    $signaturePath = __DIR__ . '/../libs/redsys/signatureUtils512/signature.php';

    if (!file_exists($utilsPath)) {
        throw new RuntimeException('No se encontró utils.php para validar SHA512.');
    }

    if (!file_exists($signaturePath)) {
        throw new RuntimeException('No se encontró signature.php para validar SHA512.');
    }

    require_once $utilsPath;
    require_once $signaturePath;

    if (!class_exists('Signature')) {
        throw new RuntimeException('No se encontró la clase Signature para validar SHA512.');
    }

    $firmaCalculada = Signature::createMerchantSignature(
        $secret,
        $merchantParameters,
        $order
    );

    return hash_equals(
        normalizarFirmaRedsys($firmaCalculada),
        normalizarFirmaRedsys($firmaRecibida)
    );
}

function normalizarCamposRespuestaRedsys(array $params): array
{
    $camposUrlEncoded = [
        'Ds_Date',
        'Ds_Hour',
        'Ds_MerchantData',
        'Ds_Response_Description'
    ];

    foreach ($camposUrlEncoded as $campo) {
        if (isset($params[$campo]) && is_string($params[$campo])) {
            $params[$campo] = rawurldecode($params[$campo]);
        }
    }

    return $params;
}

try {
    $datos = !empty($_POST) ? $_POST : $_GET;

    escribirLogRedsys('RAW: ' . json_encode($datos, JSON_UNESCAPED_UNICODE));

    $signatureVersion = $datos['Ds_SignatureVersion']
        ?? $datos['DS_SIGNATUREVERSION']
        ?? '';

    $merchantParameters = $datos['Ds_MerchantParameters']
        ?? $datos['DS_MERCHANTPARAMETERS']
        ?? '';

    $signature = $datos['Ds_Signature']
        ?? $datos['DS_SIGNATURE']
        ?? '';

    if ($merchantParameters === '') {
        escribirLogRedsys('ERROR: No se recibió Ds_MerchantParameters');
        http_response_code(400);
        echo 'KO';
        exit;
    }

    $miObj = new RedsysAPI();

    if ($signatureVersion === 'HMAC_SHA512_V2') {
        $decoded = base64UrlDecodeFlexible($merchantParameters);
    } else {
        $decoded = $miObj->decodeMerchantParameters($merchantParameters);
    }

    $params = json_decode($decoded, true);

    if (!is_array($params)) {
        escribirLogRedsys('ERROR: MerchantParameters no es JSON válido.');
        http_response_code(400);
        echo 'KO';
        exit;
    }

    $params = normalizarCamposRespuestaRedsys($params);

    $merchantData = $params['Ds_MerchantData']
        ?? $params['Ds_Merchant_MerchantData']
        ?? $params['DS_MERCHANTDATA']
        ?? '';

    $merchantData = urldecode((string)$merchantData);

    $redsysIdentifier = $params['Ds_Merchant_Identifier']
        ?? $params['DS_MERCHANT_IDENTIFIER']
        ?? null;

    $cofTxnId = $params['Ds_Merchant_Cof_Txnid']
        ?? $params['Ds_Merchant_COF_TXNID']
        ?? $params['DS_MERCHANT_COF_TXNID']
        ?? null;

    $expiryDate = $params['Ds_ExpiryDate']
        ?? $params['DS_EXPIRYDATE']
        ?? null;

    $cardNumber = $params['Ds_Card_Number']
        ?? $params['DS_CARD_NUMBER']
        ?? null;

    $cardLast4 = $params['Ds_Card_Last4']
        ?? $params['DS_CARD_LAST4']
        ?? null;

    escribirLogRedsys('DECODED: ' . json_encode($params, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    $order = $params['Ds_Order']
        ?? $params['Ds_Merchant_Order']
        ?? $params['DS_ORDER']
        ?? '';

    $responseCode = $params['Ds_Response']
        ?? $params['DS_RESPONSE']
        ?? '';

    $authCode = $params['Ds_AuthorisationCode']
        ?? $params['DS_AUTHORISATIONCODE']
        ?? null;

    $amount = $params['Ds_Amount']
        ?? $params['Ds_Merchant_Amount']
        ?? null;

    if ($order === '') {
        escribirLogRedsys('ERROR: No se pudo identificar el pedido.');
        http_response_code(400);
        echo 'KO';
        exit;
    }

    $stmtOriginal = $pdo->prepare("
        SELECT 
            ho.id,
            ho.order_id,
            ho.merchant_code,
            ho.terminal,
            ho.env,
            pc.secret_key
        FROM historico_operaciones ho
        LEFT JOIN plantillas_comercio pc
            ON pc.merchant_code = ho.merchant_code
            AND pc.terminal = ho.terminal
            AND pc.entorno = ho.env
            AND pc.activo = 1
        WHERE ho.order_id = :order_id
        ORDER BY ho.id DESC
        LIMIT 1
    ");

    $stmtOriginal->execute([
        'order_id' => $order
    ]);

    $original = $stmtOriginal->fetch();

    if (!$original) {
        escribirLogRedsys('ERROR: No existe operación en histórico para el pedido ' . $order);
        http_response_code(404);
        echo 'KO';
        exit;
    }

    if (empty($original['secret_key'])) {
        escribirLogRedsys('ERROR: No se encontró contraseña para validar firma. Pedido ' . $order);
        http_response_code(400);
        echo 'KO';
        exit;
    }

    /*
    Validación de firma de notificación.
    SHA256 mantiene la lógica actual.
    SHA512 usa signatureUtils512.
*/
    if ($signatureVersion === 'HMAC_SHA512_V2') {
        $firmaValida = validarFirmaSha512Respuesta(
            $original['secret_key'],
            $merchantParameters,
            $order,
            $signature
        );

        $expectedSignature = 'Calculada con Signature::createMerchantSignature()';
    } else {
        $expectedSignature = $miObj->createMerchantSignatureNotif(
            $original['secret_key'],
            $merchantParameters
        );

        $firmaValida = hash_equals(
            normalizarFirmaRedsys((string)$expectedSignature),
            normalizarFirmaRedsys((string)$signature)
        );
    }

    if (!$firmaValida) {
        escribirLogRedsys('ERROR: Firma inválida. Pedido ' . $order);
        escribirLogRedsys('Versión firma: ' . $signatureVersion);
        escribirLogRedsys('Firma recibida: ' . $signature);
        escribirLogRedsys('Firma esperada: ' . $expectedSignature);

        http_response_code(400);
        echo 'KO';
        exit;
    }

    $responseCodeStr = str_pad((string)$responseCode, 4, '0', STR_PAD_LEFT);

    if (ctype_digit($responseCodeStr) && (int)$responseCodeStr >= 0 && (int)$responseCodeStr <= 99) {
        $status = 'OK';
        $resultText = 'Operación autorizada';
    } else {
        $status = 'KO';
        $resultText = 'Operación rechazada';
    }

    $stmtUpdate = $pdo->prepare("
        UPDATE historico_operaciones
        SET 
            status = :status,
            result_code = :result_code,
            result_text = :result_text,
            response_json = :response_json,
            updated_at = NOW()
        WHERE id = :id
    ");

    if (str_starts_with((string)$merchantData, 'PP:')) {
        $pagoProgramadoId = (int)str_replace('PP:', '', (string)$merchantData);

        if ($pagoProgramadoId > 0) {
            $estadoProgramado = $status === 'OK' ? 'activo' : 'fallido';

            $stmtPP = $pdo->prepare("
    UPDATE pagos_programados
    SET
        estado = :estado,
        redsys_identifier = :redsys_identifier,
        redsys_cof_txnid = :redsys_cof_txnid,
        card_expiry = :card_expiry,
        card_number_masked = :card_number_masked,
        card_last4 = :card_last4,
        proxima_ejecucion = (
            SELECT MIN(fecha_prevista)
            FROM pagos_programados_ejecuciones
            WHERE pago_programado_id = :id_sub
            AND estado = 'pendiente'
        ),
        updated_at = NOW()
    WHERE id = :id
");

            $stmtPP->execute([
                'estado' => $estadoProgramado,
                'redsys_identifier' => $redsysIdentifier,
                'redsys_cof_txnid' => $cofTxnId,
                'card_expiry' => $expiryDate,
                'card_number_masked' => $cardNumber,
                'card_last4' => $cardLast4,
                'id_sub' => $pagoProgramadoId,
                'id' => $pagoProgramadoId
            ]);

            escribirLogRedsys('PAGO PROGRAMADO: ID ' . $pagoProgramadoId . ' actualizado a ' . $estadoProgramado);
        }
    }

    $stmtUpdate->execute([
        'status' => $status,
        'result_code' => $responseCodeStr,
        'result_text' => $resultText,
        'response_json' => json_encode([
            'raw' => $datos,
            'decoded' => $params,
            'signature_version' => $signatureVersion,
            'signature_valid' => true,
            'authorisation_code' => $authCode,
            'amount' => $amount
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        'id' => (int)$original['id']
    ]);

    escribirLogRedsys('OK: Pedido ' . $order . ' actualizado a ' . $status);

    echo 'OK';
} catch (Throwable $e) {
    escribirLogRedsys('EXCEPTION: ' . $e->getMessage());
    http_response_code(500);
    echo 'KO';
}
