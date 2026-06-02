<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/app.php';

requireAccesoFormulario($pdo);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Redsys - Redsys PayGold - ecomPruebas</title>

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
                        <h1>Redsys - Redsys PayGold</h1>
                        <p>
                            Generación de enlaces de pago PayGold mediante REST. Permite enviar el enlace por email, SMS o generar solo la URL.
                        </p>
                    </div>

                    <div class="page-actions">
                        <a href="<?= BASE_URL ?>servicios/historico.php?id=1" class="btn-secondary-link">
                            Histórico de operaciones
                        </a>

                        <a href="<?= BASE_URL ?>servicios/ver.php?id=1" class="btn-secondary-link">
                            Volver al servicio
                        </a>
                    </div>
                </div>

                <section class="form-help-box">
                    <strong>Nota:</strong>
                    PayGold genera un enlace de pago para que el cliente realice la operación posteriormente.
                    El tipo de operación enviado a Redsys será <strong>F</strong>.
                </section>

                <div class="redsys-layout">

                    <div class="redsys-main">

                        <section class="form-card redsys-section">
                            <div class="section-title-inline">
                                <div>
                                    <h2>Entorno, plantilla y acciones</h2>
                                    <p>Selecciona el entorno y la plantilla de comercio para precargar FUC, terminal y contraseña.</p>
                                </div>
                            </div>

                            <div class="redsys-grid-3">
                                <div class="option-block">
                                    <h3>Entorno</h3>

                                    <label class="radio-line">
                                        <input type="radio" name="entorno" value="SIS-T" checked>
                                        <span>Pruebas (SIS-T)</span>
                                    </label>

                                    <label class="radio-line">
                                        <input type="radio" name="entorno" value="SIS">
                                        <span>Real (SIS)</span>
                                    </label>
                                </div>

                                <div class="option-block">
                                    <h3>Plantillas</h3>
                                    <div id="plantillasContainer">
                                        <p class="field-hint">Cargando plantillas...</p>
                                    </div>
                                </div>

                                <div class="option-block">
                                    <h3>Acciones</h3>

                                    <button type="button" id="btnEnviarPaygold" class="btn-primary redsys-action-btn">
                                        Enviar PayGold
                                    </button>

                                    <button type="button" id="btnResetPaygold" class="btn-secondary redsys-action-btn">
                                        Reiniciar formulario
                                    </button>

                                    <small class="field-hint">
                                        Se enviará una petición REST a Redsys para generar el enlace PayGold.
                                    </small>
                                </div>
                            </div>
                        </section>

                        <section class="form-card redsys-section">
                            <div class="section-title-inline">
                                <div>
                                    <h2>Datos de comercio</h2>
                                    <p>Datos principales de la operación PayGold.</p>
                                </div>

                                <span class="badge badge-warning">TransactionType F</span>
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="ds_merchantCode">Número comercio / FUC</label>
                                    <small class="field-code">&lt;Ds_Merchant_MerchantCode&gt;</small>
                                    <input id="ds_merchantCode" type="text" required>
                                </div>

                                <div class="form-group">
                                    <label for="ds_terminal">Terminal</label>
                                    <small class="field-code">&lt;Ds_Merchant_Terminal&gt;</small>
                                    <input id="ds_terminal" type="text" required>
                                </div>

                                <div class="form-group">
                                    <div class="password-header-inline">
                                        <label for="ds_secret">Contraseña</label>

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

                                    <div class="password-input-wrap">
                                        <input id="ds_secret" type="password" autocomplete="off" required>
                                        <button type="button" class="password-toggle-btn" title="Ver contraseña">👁</button>
                                    </div>

                                    <small id="signatureHelp" class="field-hint">
                                        Se usará la librería apiRedsys.php para generar la firma SHA256.
                                    </small>
                                </div>

                                <div class="form-group">
                                    <label for="order">Id. de operación</label>
                                    <small class="field-code">&lt;Ds_Merchant_Order&gt;</small>

                                    <div class="input-action-row">
                                        <input id="order" type="text" maxlength="12" required>
                                        <button id="btnRenewOrder" type="button" class="btn-mini">
                                            Generar
                                        </button>
                                    </div>

                                    <small class="field-hint">
                                        Máximo 12 caracteres. Los 4 primeros deben ser numéricos.
                                    </small>
                                </div>

                                <div class="form-group">
                                    <label for="amount">Importe</label>
                                    <small class="field-code">&lt;Ds_Merchant_Amount&gt;</small>
                                    <input id="amount" type="text" value="100" required>
                                    <small class="field-hint">Formato Redsys en céntimos. Ejemplo: 1,00 € = 100.</small>
                                </div>

                                <div class="form-group">
                                    <label for="ds_currency">Divisa</label>
                                    <small class="field-code">&lt;Ds_Merchant_Currency&gt;</small>
                                    <select id="ds_currency">
                                        <option value="978" selected>978 - Euros</option>
                                    </select>
                                </div>

                                <div class="form-group form-group-full">
                                    <label for="merchant_url">URL de notificación</label>
                                    <small class="field-code">&lt;Ds_Merchant_MerchantURL&gt;</small>
                                    <input
                                        id="merchant_url"
                                        type="url"
                                        value="<?= BASE_URL ?>resultado/notificacion_redsys.php">
                                    <small class="field-hint">
                                        Redsys notificará aquí cuando el cliente complete el pago.
                                    </small>
                                </div>
                            </div>
                        </section>

                        <section class="form-card redsys-section">
                            <div class="section-title-inline">
                                <div>
                                    <h2>Datos PayGold</h2>
                                    <p>Información para generar y enviar el enlace de pago.</p>
                                </div>
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="customer_mail">Email del cliente</label>
                                    <small class="field-code">&lt;Ds_Merchant_Customer_Mail&gt;</small>
                                    <input id="customer_mail" type="email" placeholder="cliente@correo.com">
                                </div>

                                <div class="form-group">
                                    <label for="customer_mobile">Móvil del cliente</label>
                                    <small class="field-code">&lt;Ds_Merchant_Customer_Mobile&gt;</small>
                                    <input id="customer_mobile" type="text" placeholder="Ej. 666555444">
                                </div>

                                <div class="form-group">
                                    <label for="expiry_date_picker">Caducidad del enlace</label>
                                    <small class="field-code">&lt;Ds_Merchant_P2F_ExpiryDate&gt;</small>

                                    <input
                                        id="expiry_date_picker"
                                        type="datetime-local">

                                    <input
                                        id="expiry_date"
                                        type="hidden">

                                    <small class="field-hint">
                                        Opcional. Si se deja vacío, Redsys aplicará la caducidad por defecto.
                                    </small>
                                </div>

                                <div class="form-group">
                                    <label for="identifier">Solicitar referencia/token</label>
                                    <small class="field-code">&lt;Ds_Merchant_Identifier&gt;</small>
                                    <select id="identifier">
                                        <option value="">No solicitar</option>
                                        <option value="REQUIRED">REQUIRED - Solicitar token</option>
                                    </select>
                                </div>

                                <div class="form-group form-group-full">
                                    <label for="sms_text">Texto SMS personalizado</label>
                                    <small class="field-code">&lt;Ds_Merchant_Customer_Sms_Text&gt;</small>
                                    <textarea id="sms_text" rows="3" placeholder="Ej. Puede pagar su operación en @URL@"></textarea>
                                    <small class="field-hint">
                                        Si personalizas el SMS, debe incluir @URL@.
                                    </small>
                                </div>
                            </div>
                        </section>

                        <section class="form-card redsys-section">
                            <div class="section-title-inline">
                                <div>
                                    <h2>Personalización email</h2>
                                    <p>Datos opcionales para construir el XML de personalización del correo.</p>
                                </div>
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="buyer_name">Nombre comprador</label>
                                    <small class="field-code">&lt;nombreComprador&gt;</small>
                                    <input id="buyer_name" type="text">
                                </div>

                                <div class="form-group">
                                    <label for="buyer_address">Dirección comprador</label>
                                    <small class="field-code">&lt;direccionComprador&gt;</small>
                                    <input id="buyer_address" type="text">
                                </div>

                                <div class="form-group">
                                    <label for="mail_subject">Asunto email</label>
                                    <small class="field-code">&lt;subjectMailCliente&gt;</small>
                                    <input id="mail_subject" type="text" placeholder="Solicitud de pago">
                                </div>

                                <div class="form-group">
                                    <label for="free_text">Texto libre</label>
                                    <small class="field-code">&lt;textoLibre1&gt;</small>
                                    <input id="free_text" type="text" placeholder="Detalle de la operación">
                                </div>
                            </div>
                        </section>

                        <section id="paygoldResponseBox" class="form-card redsys-section" hidden>
                            <div class="section-title-inline">
                                <div>
                                    <h2>Respuesta PayGold</h2>
                                    <p>Resultado devuelto por Redsys tras solicitar el enlace.</p>
                                </div>

                                <span id="paygoldStatusBadge" class="badge badge-warning">PENDIENTE</span>
                            </div>

                            <div class="history-detail-grid">
                                <div>
                                    <span>Estado</span>
                                    <strong id="responseStatus">—</strong>
                                </div>

                                <div>
                                    <span>Código</span>
                                    <strong id="responseCode">—</strong>
                                </div>

                                <div>
                                    <span>Pedido</span>
                                    <strong id="responseOrder">—</strong>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>URL PayGold</label>
                                <input id="responsePaygoldUrl" type="text" readonly>
                            </div>

                            <div class="form-actions form-actions-between">
                                <a id="responseOpenUrl" href="#" target="_blank" class="btn-primary-link" hidden>
                                    Abrir enlace PayGold
                                </a>

                                <button type="button" id="btnCopyPaygoldUrl" class="btn-secondary">
                                    Copiar URL
                                </button>
                            </div>
                        </section>

                    </div>

                    <aside class="redsys-side">
                        <section class="form-card sticky-panel">
                            <div class="section-card-header">
                                <h2>Vista previa PayGold</h2>
                                <p>JSON que se enviará firmado a Redsys.</p>
                            </div>

                            <div class="preview-meta preview-meta-3">
                                <div>
                                    <span>Entorno</span>
                                    <strong id="preview_entorno">SIS-T</strong>
                                </div>

                                <div>
                                    <span>Firma</span>
                                    <strong id="preview_signature">SHA256</strong>
                                </div>

                                <div>
                                    <span>Operación</span>
                                    <strong>PayGold</strong>
                                </div>
                            </div>

                            <h3 class="preview-title">MerchantParameters</h3>
                            <pre id="merchant_preview" class="json-preview">{}</pre>
                        </section>
                    </aside>

                </div>

            </main>

            <?php include __DIR__ . '/../../includes/footer.php'; ?>

        </div>
    </div>

    <script src="<?= BASE_URL ?>js/redsys-paygold.js"></script>

</body>

</html>