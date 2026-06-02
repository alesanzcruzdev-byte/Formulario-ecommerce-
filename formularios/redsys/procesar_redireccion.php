<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/app.php';

requireAccesoFormulario($pdo, 'formularios/Redsys/redireccion.php');

function obtenerUrlRedsys(string $entorno): string
{
    return match ($entorno) {
        'SIS' => 'https://sis.redsys.es/sis/realizarPago',
        'SIS-I' => 'https://sis-t.redsys.es:25443/sis/realizarPago',
        default => 'https://sis-t.redsys.es:25443/sis/realizarPago',
    };
}

function limpiarParametroRedsys(string $valor): string
{
    return trim($valor);
}

function validarMerchantParams(array $params): array
{
    $errores = [];

    $obligatorios = [
        'Ds_Merchant_MerchantCode' => 'Número de comercio',
        'Ds_Merchant_Terminal' => 'Terminal',
        'Ds_Merchant_TransactionType' => 'Tipo de operación',
        'Ds_Merchant_Order' => 'Número de pedido',
        'Ds_Merchant_Amount' => 'Importe',
        'Ds_Merchant_Currency' => 'Divisa',
    ];

    foreach ($obligatorios as $campo => $nombre) {
        if (!isset($params[$campo]) || trim((string)$params[$campo]) === '') {
            $errores[] = "Falta el campo obligatorio: {$nombre} ({$campo}).";
        }
    }

    if (isset($params['Ds_Merchant_Order']) && !preg_match('/^[0-9A-Za-z]{1,12}$/', (string)$params['Ds_Merchant_Order'])) {
        $errores[] = 'El número de pedido debe tener máximo 12 caracteres alfanuméricos.';
    }

    if (isset($params['Ds_Merchant_Amount']) && !preg_match('/^\d+$/', (string)$params['Ds_Merchant_Amount'])) {
        $errores[] = 'El importe debe enviarse en céntimos, solo con números. Ejemplo: 1225.';
    }

    return $errores;
}

function normalizarMerchantParams(array $params): array
{
    $normalizados = [];

    foreach ($params as $key => $value) {
        $key = trim((string)$key);

        if ($key === '') {
            continue;
        }

        if (is_array($value)) {
            continue;
        }

        $value = limpiarParametroRedsys((string)$value);

        if ($value === '') {
            continue;
        }

        $normalizados[$key] = $value;
    }

    return $normalizados;
}

function generarFirmaSha256(array $params, string $secret): array
{
    require_once __DIR__ . '/../../libs/redsys/apiRedsys.php';

    if (!class_exists('RedsysAPI')) {
        throw new RuntimeException('No se encontró la clase RedsysAPI en libs/redsys/apiRedsys.php.');
    }

    $miObj = new RedsysAPI();

    foreach ($params as $key => $value) {
        $miObj->setParameter($key, $value);
    }

    $merchantParameters = $miObj->createMerchantParameters();
    $signature = $miObj->createMerchantSignature($secret);

    return [
        'Ds_SignatureVersion' => 'HMAC_SHA256_V1',
        'Ds_MerchantParameters' => $merchantParameters,
        'Ds_Signature' => $signature,
    ];
}

function base64UrlEncodeNoPadding(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function generarFirmaSha512(array $params, string $secret): array
{
    $utilsPath = __DIR__ . '/../../libs/redsys/signatureUtils512/utils.php';
    $signaturePath = __DIR__ . '/../../libs/redsys/signatureUtils512/signature.php';

    if (!file_exists($utilsPath)) {
        throw new RuntimeException('No se encontró utils.php en libs/redsys/signatureUtils512/.');
    }

    if (!file_exists($signaturePath)) {
        throw new RuntimeException('No se encontró signature.php en libs/redsys/signatureUtils512/.');
    }

    require_once $utilsPath;
    require_once $signaturePath;

    if (!class_exists('Signature')) {
        throw new RuntimeException('No se encontró la clase Signature para firma SHA512.');
    }

    $order = trim((string)($params['Ds_Merchant_Order'] ?? ''));

    if ($order === '') {
        throw new RuntimeException('No se puede firmar en SHA512 sin Ds_Merchant_Order.');
    }

    $json = json_encode($params, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    if ($json === false) {
        throw new RuntimeException('No se pudieron codificar los MerchantParameters en JSON.');
    }

    $merchantParameters = base64UrlEncodeNoPadding($json);

    $signature = Signature::createMerchantSignature(
        $secret,
        $merchantParameters,
        $order
    );

    return [
        'Ds_SignatureVersion' => 'HMAC_SHA512_V2',
        'Ds_MerchantParameters' => $merchantParameters,
        'Ds_Signature' => $signature,
        'json' => $json
    ];
}


$errores = [];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . 'formularios/Redsys/redireccion.php');
    exit;
}

$merchantJson = $_POST['merchant_json'] ?? '';
$secret = trim($_POST['ds_secret_post'] ?? '');
$signatureType = $_POST['signature_type_post'] ?? 'sha256';
$entorno = $_POST['entorno_post'] ?? 'SIS-T';

if ($merchantJson === '') {
    $errores[] = 'No se han recibido parámetros de operación.';
}

if ($secret === '') {
    $errores[] = 'No se ha recibido la contraseña de comercio.';
}

$params = json_decode($merchantJson, true);

if (!is_array($params)) {
    $errores[] = 'Los parámetros recibidos no tienen un formato JSON válido.';
    $params = [];
}

$params = normalizarMerchantParams($params);
$errores = array_merge($errores, validarMerchantParams($params));

$resultadoFirma = null;
$urlRedsys = obtenerUrlRedsys($entorno);

if (empty($errores)) {
    try {
        if ($signatureType === 'sha512') {
            $resultadoFirma = generarFirmaSha512($params, $secret);
        } else {
            $resultadoFirma = generarFirmaSha256($params, $secret);
        }
    } catch (Throwable $e) {
        $errores[] = $e->getMessage();
    }
}

if (empty($errores) && $resultadoFirma !== null) {
    // Guardar histórico de operación creada/enviada
    try {
        $stmtFormulario = $pdo->prepare("
        SELECT id, servicio_id
        FROM formularios
        WHERE ruta = :ruta
        LIMIT 1
    ");

        $stmtFormulario->execute([
            'ruta' => 'formularios/Redsys/redireccion.php'
        ]);

        $formularioActual = $stmtFormulario->fetch();

        $servicioIdHist = $formularioActual ? (int)$formularioActual['servicio_id'] : 1;
        $formularioIdHist = $formularioActual ? (int)$formularioActual['id'] : null;

        $amount = isset($params['Ds_Merchant_Amount']) ? (int)$params['Ds_Merchant_Amount'] : null;
        $amountDisplay = $amount !== null ? number_format($amount / 100, 2, ',', '.') . ' €' : null;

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
            'CREATED',
            NULL,
            'Operación preparada y enviada a Redsys',
            :request_json,
            NULL
        )
    ");

        $stmtHist->execute([
            'servicio_id' => $servicioIdHist,
            'formulario_id' => $formularioIdHist,
            'usuario_id' => $_SESSION['usuario_id'] ?? null,
            'env' => $entorno,
            'action' => 'redireccion',
            'order_id' => $params['Ds_Merchant_Order'] ?? '',
            'merchant_code' => $params['Ds_Merchant_MerchantCode'] ?? null,
            'terminal' => $params['Ds_Merchant_Terminal'] ?? null,
            'transaction_type' => $params['Ds_Merchant_TransactionType'] ?? null,
            'currency' => $params['Ds_Merchant_Currency'] ?? null,
            'amount' => $amount,
            'amount_display' => $amountDisplay,
            'signature_type' => $signatureType,
            'signature_version' => $resultadoFirma['Ds_SignatureVersion'] ?? null,
            'request_json' => json_encode([
                'merchant_params' => $params,
                'redsys_payload' => [
                    'Ds_SignatureVersion' => $resultadoFirma['Ds_SignatureVersion'] ?? null,
                    'Ds_MerchantParameters' => $resultadoFirma['Ds_MerchantParameters'] ?? null,
                    'Ds_Signature' => $resultadoFirma['Ds_Signature'] ?? null,
                ],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        ]);
    } catch (Throwable $e) {
        // No bloqueamos el envío a Redsys si falla el histórico.
    }
}



if (!empty($errores)) {
?>
    <!DOCTYPE html>
    <html lang="es">

    <head>
        <meta charset="UTF-8">
        <title>Error Redsys - ecomPruebas</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <link rel="stylesheet" href="<?= BASE_URL ?>css/estilos.css">
    </head>

    <body>

        <?php include __DIR__ . '/../../includes/header.php'; ?>

        <div class="app-layout">
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

            <div class="main-area">
                <main class="main-content">
                    <div class="page-title">
                        <h1>No se pudo preparar la operación</h1>
                        <p>Revisa los datos del formulario antes de enviarlo a Redsys.</p>
                    </div>

                    <section class="form-card">
                        <div class="alert-error">
                            <?php foreach ($errores as $error): ?>
                                <div><?= htmlspecialchars($error) ?></div>
                            <?php endforeach; ?>
                        </div>

                        <div class="form-actions">
                            <a href="<?= BASE_URL ?>formularios/Redsys/redireccion.php" class="btn-secondary-link">
                                Volver al formulario
                            </a>
                        </div>
                    </section>
                </main>

                <?php include __DIR__ . '/../../includes/footer.php'; ?>
            </div>
        </div>

    </body>

    </html>
<?php
    exit;
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Conectando con Redsys...</title>
</head>

<body onload="document.getElementById('formRedsys').submit();">

    <form id="formRedsys" name="formRedsys" action="<?= htmlspecialchars($urlRedsys) ?>" method="POST">
        <input type="hidden" name="Ds_SignatureVersion" value="<?= htmlspecialchars($resultadoFirma['Ds_SignatureVersion']) ?>">
        <input type="hidden" name="Ds_MerchantParameters" value="<?= htmlspecialchars($resultadoFirma['Ds_MerchantParameters']) ?>">
        <input type="hidden" name="Ds_Signature" value="<?= htmlspecialchars($resultadoFirma['Ds_Signature']) ?>">
    </form>

    <noscript>
        <p>JavaScript está desactivado. Pulsa el botón para continuar a Redsys.</p>

        <button type="submit" form="formRedsys">
            Continuar a Redsys
        </button>
    </noscript>

</body>

</html>