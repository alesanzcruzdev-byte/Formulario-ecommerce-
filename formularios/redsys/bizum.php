<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/app.php';

requireAccesoFormulario($pdo);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Redsys - Bizum - ecomPruebas</title>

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
                        <h1>Redsys - Bizum</h1>
                        <p>
                            Formulario de pruebas para operaciones de pago por Bizum. Incluye verificación RTP y flujos de pago directo o por redirección.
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
                    Bizum es un método de pago instantáneo mediante teléfono móvil. El flujo comienza con una verificación RTP (Ready To Pay)
                    para conocer el estado del cliente, luego se puede hacer un pago directo REST o redirección al gateway de Bizum.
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

                                    <button type="button" id="btnVerificarRTP" class="btn-primary redsys-action-btn">
                                        1. Verificar RTP
                                    </button>

                                    <button type="button" id="btnEnviarBizum" class="btn-primary redsys-action-btn" disabled>
                                        2. Enviar Pago
                                    </button>

                                    <button type="button" id="btnResetFormulario" class="btn-secondary redsys-action-btn">
                                        Reiniciar formulario
                                    </button>
                                </div>
                            </div>
                        </section>

                        <section class="form-card redsys-section">
                            <div class="section-title-inline">
                                <div>
                                    <h2>Datos de comercio</h2>
                                    <p>Datos principales de la operación Bizum.</p>
                                </div>

                                <span class="badge badge-warning">PayMethod: z</span>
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

                                <div class="form-group">
                                    <label for="transaction_type">Tipo de operación</label>
                                    <small class="field-code">&lt;Ds_Merchant_TransactionType&gt;</small>
                                    <select id="transaction_type">
                                        <option value="0" selected>0 - Autenticación y liquidación</option>
                                        <option value="7">7 - Solo autenticación</option>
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
                                        Redsys notificará aquí cuando se complete o deniegue el pago.
                                    </small>
                                </div>
                            </div>
                        </section>

                        <section class="form-card redsys-section">
                            <div class="section-title-inline">
                                <div>
                                    <h2>Datos del cliente - Bizum</h2>
                                    <p>Información del teléfono móvil para la operación Bizum.</p>
                                </div>
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="bizum_mobile">Teléfono móvil</label>
                                    <small class="field-code">&lt;Ds_Merchant_Bizum_MobileNumber&gt;</small>
                                    <input id="bizum_mobile" type="text" placeholder="+34666555444" required>
                                    <small class="field-hint">
                                        Incluir código de país internacional. Ejemplo: +34 para España.
                                    </small>
                                </div>

                                <div class="form-group">
                                    <label for="consumer_language">Idioma (Redirección)</label>
                                    <small class="field-code">&lt;Ds_Merchant_ConsumerLanguage&gt;</small>
                                    <select id="consumer_language">
                                        <option value="001" selected>001 - Español</option>
                                        <option value="002">002 - Inglés</option>
                                        <option value="004">004 - Francés</option>
                                        <option value="005">005 - Alemán</option>
                                    </select>
                                    <small class="field-hint">Solo se usa en redirección.</small>
                                </div>

                                <div class="form-group form-group-full">
                                    <label for="url_ok">URL Éxito (Redirección)</label>
                                    <small class="field-code">&lt;Ds_Merchant_UrlOk&gt;</small>
                                    <input
                                        id="url_ok"
                                        type="url"
                                        placeholder="https://midominio.com/ok.php">
                                    <small class="field-hint">URL a la que se redirige si el pago es exitoso (redirección).</small>
                                </div>

                                <div class="form-group form-group-full">
                                    <label for="url_ko">URL Error (Redirección)</label>
                                    <small class="field-code">&lt;Ds_Merchant_UrlKo&gt;</small>
                                    <input
                                        id="url_ko"
                                        type="url"
                                        placeholder="https://midominio.com/ko.php">
                                    <small class="field-hint">URL a la que se redirige si el pago es denegado (redirección).</small>
                                </div>
                            </div>
                        </section>

                        <section class="form-card redsys-section">
                            <div class="section-title-inline">
                                <div>
                                    <h2>Flujo de pago</h2>
                                    <p>Selecciona el tipo de flujo de pago que deseas utilizar.</p>
                                </div>
                            </div>

                            <div class="form-grid">
                                <div class="option-block form-group-full">
                                    <h3>Método de pago</h3>

                                    <label class="radio-line">
                                        <input type="radio" name="flujo_bizum" value="rest" checked>
                                        <span>
                                            <strong>REST (Recomendado)</strong> - Pago directo después de verificar RTP. 
                                            El cliente autentica en su app bancaria.
                                        </span>
                                    </label>

                                    <label class="radio-line">
                                        <input type="radio" name="flujo_bizum" value="redireccion">
                                        <span>
                                            <strong>Redirección</strong> - Redirige al gateway de Bizum. 
                                            Usar si no conoces el teléfono o el cliente no tiene RTP.
                                        </span>
                                    </label>
                                </div>
                            </div>
                        </section>

                        <section id="rtpCheckResult" class="form-card redsys-section" hidden>
                            <div class="section-title-inline">
                                <div>
                                    <h2>Resultado RTP Check</h2>
                                    <p>Estado de verificación Bizum/RTP del cliente.</p>
                                </div>
                            </div>

                            <div id="rtpStatus" class="form-grid">
                                <!-- Rellenado dinámicamente -->
                            </div>
                        </section>

                        <section id="bizumResponseBox" class="form-card redsys-section" hidden>
                            <div class="section-title-inline">
                                <div>
                                    <h2>Respuesta Bizum</h2>
                                    <p>Resultado devuelto por Redsys tras solicitar el pago.</p>
                                </div>
                            </div>

                            <div id="bizumResponse" class="form-grid">
                                <!-- Rellenado dinámicamente -->
                            </div>
                        </section>

                    </div>

                    <aside class="redsys-side">
                        <section class="form-card redsys-section sticky-panel">
                            <div class="section-card-header">
                                <h2>Vista previa</h2>
                                <p>Parametros preparados antes de firmar.</p>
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
                                    <span>Flujo</span>
                                    <strong id="preview_flujo">REST</strong>
                                </div>
                            </div>

                            <h3 class="preview-title">MerchantParameters</h3>
                            <pre id="merchant_preview" class="json-preview">{}</pre>

                            <div class="form-help-box">
                                <strong>Nota:</strong>
                                la contrasena no se muestra aqui; solo se usa en el envio para generar la firma.
                            </div>
                        </section>
                    </aside>
                </div>

            </main>

        </div>

    </div>

    <script src="<?= BASE_URL ?>js/redsys-bizum.js"></script>

</body>

</html>
