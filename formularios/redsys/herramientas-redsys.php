<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/app.php';

requireAccesoFormulario($pdo);

$nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Usuario';
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Herramientas Redsys - ecomPruebas</title>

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

                <div class="page-header-actions">
                    <div class="page-title">
                        <h1>Herramientas Redsys</h1>
                        <p>Utilidades para Base64, MerchantParameters, JSON y cálculo de firmas.</p>
                    </div>

                    <div class="page-actions">
                        <button id="btnClearAll" type="button" class="btn-secondary">
                            Limpiar todo
                        </button>

                        <button id="btnCopyOutput" type="button" class="btn-primary">
                            Copiar salida
                        </button>

                        <a href="<?= BASE_URL ?>servicios/ver.php?id=1" class="btn-secondary-link">
                            Volver al servicio
                        </a>
                    </div>
                </div>

                <section class="form-help-box">
                    <strong>Uso técnico:</strong>
                    estas herramientas sirven para depurar integraciones Redsys. No lanzan operaciones ni modifican histórico.
                </section>

                <div class="tools-grid">

                    <section class="form-card tools-card">
                        <div class="section-card-header">
                            <h2>Base64</h2>
                            <p>Codifica o decodifica texto en Base64 compatible con UTF-8.</p>
                        </div>

                        <div class="form-group">
                            <label for="b64Text">Texto</label>
                            <textarea id="b64Text" rows="6" placeholder="Pega aquí el texto..."></textarea>
                        </div>

                        <div class="form-group">
                            <label for="b64Value">Base64</label>
                            <textarea id="b64Value" rows="6" class="mono-textarea" placeholder="Pega aquí el Base64..."></textarea>
                        </div>

                        <div class="form-actions">
                            <button id="btnEncodeB64" type="button" class="btn-primary">
                                Texto → Base64
                            </button>

                            <button id="btnDecodeB64" type="button" class="btn-secondary">
                                Base64 → Texto
                            </button>

                            <button id="btnSwapB64" type="button" class="btn-secondary">
                                Intercambiar
                            </button>
                        </div>
                    </section>

                    <section class="form-card tools-card">
                        <div class="section-card-header">
                            <h2>MerchantParameters</h2>
                            <p>Decodifica `Ds_MerchantParameters` y vuelve a codificar JSON.</p>
                        </div>

                        <div class="form-group">
                            <label for="mpB64">MerchantParameters Base64</label>
                            <textarea id="mpB64" rows="6" class="mono-textarea" placeholder="Pega aquí Ds_MerchantParameters..."></textarea>
                        </div>

                        <div class="form-group">
                            <label for="mpJson">Objeto JSON</label>
                            <textarea id="mpJson" rows="6" class="mono-textarea" placeholder='Ej: {"Ds_Merchant_Amount":"100"}'></textarea>
                        </div>

                        <div class="form-actions">
                            <button id="btnMpDecode" type="button" class="btn-primary">
                                Base64 → JSON
                            </button>

                            <button id="btnMpEncode" type="button" class="btn-secondary">
                                JSON → Base64
                            </button>

                            <button id="btnMpPretty" type="button" class="btn-secondary">
                                Pretty JSON
                            </button>

                            <button id="btnMpMinify" type="button" class="btn-secondary">
                                Minify JSON
                            </button>
                        </div>
                    </section>

                    <section class="form-card tools-card tools-card-full">
                        <div class="section-card-header">
                            <h2>Firma Redsys</h2>
                            <p>Calcula la firma a partir de clave de comercio y MerchantParameters.</p>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label>Tipo de firma</label>

                                <div class="signature-selector-inline">
                                    <label class="signature-option-mini">
                                        <input type="radio" name="signature_type" value="sha256" checked>
                                        <span>SHA256</span>
                                    </label>

                                    <label class="signature-option-mini">
                                        <input type="radio" name="signature_type" value="sha512">
                                        <span>SHA512</span>
                                    </label>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="sigSecret">Contraseña comercio</label>
                                <div class="password-input-wrap">
                                    <input id="sigSecret" type="password" autocomplete="off" placeholder="Clave de comercio">
                                    <button type="button" class="password-toggle-btn" title="Ver contraseña">👁</button>
                                </div>
                            </div>

                            <div class="form-group form-group-full">
                                <label for="sigMpB64">MerchantParameters Base64</label>
                                <input id="sigMpB64" type="text" class="mono-input" placeholder="Pega aquí Ds_MerchantParameters">
                            </div>
                        </div>

                        <div class="form-help-box">
                            <strong>Nota:</strong>
                            si quieres calcular la firma desde JSON, primero usa el bloque MerchantParameters para convertir JSON → Base64.
                        </div>

                        <div class="form-group" style="margin-top: 18px;">
                            <label for="sigSignatureOut">Firma calculada</label>
                            <textarea
                                id="sigSignatureOut"
                                rows="3"
                                class="mono-textarea"
                                placeholder="Aquí se mostrará la firma calculada..."
                                readonly></textarea>
                        </div>

                        <div class="form-actions">
                            <button id="btnCalcSignature" type="button" class="btn-primary">
                                Calcular firma
                            </button>

                            <button id="btnCopySignature" type="button" class="btn-secondary">
                                Copiar firma
                            </button>
                        </div>
                    </section>


                    <section class="form-card tools-card tools-card-full">
                        <div class="section-card-header">
                            <h2>Firma de ficheros</h2>
                            <p>Calcula la firma de un registro de tipo Operación para operativa directa por fichero.</p>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="fileKeyB64">Clave de comercio Base64</label>
                                <input
                                    id="fileKeyB64"
                                    type="text"
                                    class="mono-input"
                                    placeholder="Ej. sq7HjUOBfKmC576ILgsKd5srU87OgJ7">
                                <small class="field-hint">
                                    Clave del comercio en Base64.
                                </small>
                            </div>

                            <div class="form-group">
                                <label for="fileOrder">Número de pedido / Order</label>
                                <input
                                    id="fileOrder"
                                    type="text"
                                    class="mono-input"
                                    placeholder="Ej. 123456789123">
                                <small class="field-hint">
                                    Se usa para derivar la clave de firma.
                                </small>
                            </div>

                            <div class="form-group form-group-full">
                                <label for="fileOperationRecord">Registro Operación</label>
                                <textarea
                                    id="fileOperationRecord"
                                    rows="5"
                                    class="mono-textarea"
                                    placeholder="Ej. 02;999008881;001;000000000001;02;123456789123;978;000000000001.00;"></textarea>
                                <small class="field-hint">
                                    Respeta exactamente el formato, separadores y el punto y coma final.
                                </small>
                            </div>

                            <div class="form-group form-group-full">
                                <label for="fileSignatureOut">Firma calculada Base64</label>
                                <textarea
                                    id="fileSignatureOut"
                                    rows="3"
                                    class="mono-textarea"
                                    placeholder="Aquí se mostrará la firma calculada..."
                                    readonly></textarea>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button id="btnCalcFileSignature" type="button" class="btn-primary">
                                Calcular firma de fichero
                            </button>

                            <button id="btnCopyFileSignature" type="button" class="btn-secondary">
                                Copiar firma
                            </button>
                        </div>
                    </section>


                </div>

            </main>

            <?php include __DIR__ . '/../../includes/footer.php'; ?>

        </div>
    </div>

    <script src="<?= BASE_URL ?>js/herramientas-redsys.js"></script>

</body>

</html>