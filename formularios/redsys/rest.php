<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/app.php';

requireAccesoFormulario($pdo);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Redsys - Redsys REST - ecomPruebas</title>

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
                        <h1>Redsys - Redsys REST</h1>
                        <p>
                            Formulario de pruebas para operaciones REST. Flujo 3DSv2 guiado por pasos.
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
                    esta primera versión genera el JSON de cada paso. Después conectaremos el envío real REST,
                    la firma y el guardado de request/response en histórico.
                    En REST directo se pueden enviar datos de tarjeta; si se trabaja con inSite, se usará
                    <strong>Ds_Merchant_idOper</strong> en lugar de PAN, caducidad y CVV2.
                </section>

                <div class="redsys-layout">

                    <div class="redsys-main">

                        <section class="form-card redsys-section">
                            <div class="section-title-inline">
                                <div>
                                    <h2>Flujo REST 3DSv2</h2>
                                    <p>Selecciona el paso del flujo que quieres preparar.</p>
                                </div>
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="restStep">Paso del flujo</label>
                                    <select id="restStep">
                                        <option value="init" selected>1. Iniciar petición</option>
                                        <option value="method">2. Ejecutar 3DSMethod</option>
                                        <option value="auth">3. Petición de autorización</option>
                                        <option value="challenge">4. Ejecutar Challenge</option>
                                        <option value="confirm">5. Confirmación de autorización</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="restOperationType">Tipo de operación</label>
                                    <select id="restOperationType">
                                        <option value="3dsv2" selected>REST 3DSv2</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-help-box">
                                <span id="restStepHint">
                                    Paso 1 seleccionado: prepara la petición inicial para obtener la información necesaria del flujo EMV3DS.
                                </span>
                            </div>
                        </section>

                        <section class="form-card redsys-section">
                            <div class="section-title-inline">
                                <div>
                                    <h2>Entorno, plantillas y acciones</h2>
                                    <p>Selecciona entorno y plantilla de comercio para precargar datos.</p>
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
                                        <input type="radio" name="entorno" value="SIS-I">
                                        <span>Integración (SIS-I)</span>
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

                                    <button id="btnResetRest" type="button" class="btn-secondary redsys-action-btn">
                                        Reiniciar paso
                                    </button>

                                    <button id="btnEnviarRest" type="button" class="btn-secondary redsys-action-btn">
                                        Enviar REST
                                    </button>

                                    <small class="field-hint">
                                        El envío real lo conectaremos en el siguiente bloque.
                                    </small>
                                </div>
                            </div>
                        </section>

                        <section class="form-card redsys-section" id="rest-step-init">
                            <div class="section-title-inline">
                                <div>
                                    <h2>Paso 1 · Iniciar petición</h2>
                                    <p>Construcción de la solicitud inicial REST para arranque de flujo 3DSv2.</p>
                                </div>

                                <span class="badge badge-warning">Requerido</span>
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="rest_merchantCode">Número comercio / FUC</label>
                                    <small class="field-code">&lt;Ds_Merchant_MerchantCode&gt;</small>
                                    <input id="rest_merchantCode" type="text" data-rest="Ds_Merchant_MerchantCode">
                                </div>

                                <div class="form-group">
                                    <label for="rest_terminal">Terminal</label>
                                    <small class="field-code">&lt;Ds_Merchant_Terminal&gt;</small>
                                    <input id="rest_terminal" type="text" data-rest="Ds_Merchant_Terminal">
                                </div>

                                <div class="form-group">
                                    <div class="password-header-inline">
                                        <label for="rest_secretKey">Contraseña</label>

                                        <div class="signature-selector-inline">

                                            <label class="signature-option-mini">
                                                <input type="radio" name="rest_signature_type" value="sha256" checked>
                                                <span>SHA256</span>
                                            </label>

                                            <label class="signature-option-mini">
                                                <input type="radio" name="rest_signature_type" value="sha512">
                                                <span>SHA512</span>
                                            </label>

                                        </div>
                                    </div>

                                    <div class="password-input-wrap">
                                        <input id="rest_secretKey" type="password" autocomplete="off">
                                        <button type="button" class="password-toggle-btn" title="Ver contraseña">👁</button>
                                    </div>

                                    <small class="field-hint">
                                        Se usará para firmar la petición REST según el algoritmo seleccionado.
                                    </small>
                                </div>

                                <div class="form-group">
                                    <label for="rest_transactionType">Tipo de operación</label>
                                    <small class="field-code">&lt;Ds_Merchant_TransactionType&gt;</small>
                                    <select id="rest_transactionType" data-rest="Ds_Merchant_TransactionType">
                                        <option value="">Vacío</option>
                                        <option value="0" selected>0 - Autorización</option>
                                        <option value="1">1 - Pre-autorización</option>
                                        <option value="2">2 - Confirmación pre-autorización</option>
                                        <option value="3">3 - Devolución</option>
                                        <option value="5">5 - Pago recurrente inicial</option>
                                        <option value="6">6 - Pago recurrente sucesivo</option>
                                        <option value="7">7 - Pre-autenticación</option>
                                        <option value="8">8 - Confirmación pre-autenticación</option>
                                        <option value="9">9 - Anulación pre-autorización</option>
                                        <option value="15">15 - Paygold</option>
                                        <option value="34">34 - Devolución sin original</option>
                                        <option value="45">45 - Anulación de pago</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="rest_order">Id. de operación</label>
                                    <small class="field-code">&lt;Ds_Merchant_Order&gt;</small>
                                    <div class="input-action-row">
                                        <input id="rest_order" type="text" maxlength="12" data-rest="Ds_Merchant_Order">
                                        <button id="btnGenerateRestOrder" type="button" class="btn-mini">
                                            Generar
                                        </button>
                                    </div>
                                    <small class="field-hint">Máximo 12 caracteres. Los 4 primeros deben ser numéricos.</small>
                                </div>

                                <div class="form-group">
                                    <label for="rest_amount">Importe</label>
                                    <small class="field-code">&lt;Ds_Merchant_Amount&gt;</small>
                                    <input id="rest_amount" type="number" placeholder="Ej. 1450" value="100" data-rest="Ds_Merchant_Amount">
                                    <small class="field-hint">Formato Redsys: 14,50 € = 1450.</small>
                                </div>

                                <div class="form-group">
                                    <label for="rest_currency">Divisa</label>
                                    <small class="field-code">&lt;Ds_Merchant_Currency&gt;</small>
                                    <select id="rest_currency" data-rest="Ds_Merchant_Currency">
                                        <option value="978" selected>978 - Euros</option>
                                        <option value="840">840 - Dólares</option>
                                        <option value="826">826 - Libras</option>
                                        <option value="">Vacío</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="rest_pan">Nº de tarjeta</label>
                                    <small class="field-code">&lt;Ds_Merchant_Pan&gt;</small>
                                    <input id="rest_pan" type="text" data-rest="Ds_Merchant_Pan">
                                </div>

                                <div class="form-group">
                                    <label for="rest_expiryDate">Caducidad</label>
                                    <small class="field-code">&lt;Ds_Merchant_ExpiryDate&gt;</small>
                                    <input id="rest_expiryDate" type="text" placeholder="AAMM" data-rest="Ds_Merchant_ExpiryDate">
                                    <small class="field-hint">Ejemplo: diciembre de 2049 = 4912.</small>
                                </div>

                                <div class="form-group">
                                    <label for="rest_cvv2">CVV2</label>
                                    <small class="field-code">&lt;Ds_Merchant_CVV2&gt;</small>
                                    <input id="rest_cvv2" type="text" placeholder="123" data-rest="Ds_Merchant_CVV2">
                                </div>

                                <div class="form-group">
                                    <label for="rest_identifier">Referencia</label>
                                    <small class="field-code">&lt;Ds_Merchant_Identifier&gt;</small>

                                    <label class="radio-line">
                                        <input id="rest_requestReference" type="checkbox">
                                        <span>Solicitar referencia</span>
                                    </label>

                                    <input id="rest_identifier" type="text" data-rest="Ds_Merchant_Identifier">
                                </div>

                                <div class="form-group">
                                    <label for="rest_idOper">Id. operación InSite</label>
                                    <small class="field-code">&lt;Ds_Merchant_idOper&gt;</small>
                                    <input id="rest_idOper" type="text" data-rest="Ds_Merchant_idOper">
                                </div>

                                <div class="form-group">
                                    <label for="rest_threeDSInfo">Tipo de información 3DSecure</label>
                                    <small class="field-code">&lt;threeDSInfo&gt;</small>
                                    <select id="rest_threeDSInfo">
                                        <option value="">Vacío</option>
                                        <option value="CardData" selected>CardData</option>
                                        <option value="3RI-Recurring">3RI-Recurring</option>
                                        <option value="AuthenticationData">AuthenticationData</option>
                                        <option value="ChallengeResponse">ChallengeResponse</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="rest_excepSca">Exención SCA</label>
                                    <small class="field-code">&lt;Ds_Merchant_Excep_SCA&gt;</small>
                                    <select id="rest_excepSca" data-rest="Ds_Merchant_Excep_SCA">
                                        <option value="" selected>Ninguno</option>
                                        <option value="MIT">MIT - Pago iniciado por el comercio</option>
                                        <option value="LWV">LWV - Importe bajo</option>
                                        <option value="TRA">TRA - Riesgo analizado</option>
                                        <option value="COR">COR - Pago corporativo seguro</option>
                                        <option value="ATD">ATD - Autenticación delegada</option>
                                        <option value="WHL">WHL</option>
                                    </select>
                                </div>
                            </div>
                        </section>

                        <section class="form-card redsys-section" id="rest-step-method" hidden>
                            <div class="section-title-inline">
                                <div>
                                    <h2>Paso 2 · Ejecutar 3DSMethod</h2>
                                    <p>Prepara el bloque threeDSMethodData con URL de notificación y threeDSServerTransID.</p>
                                </div>

                                <span class="badge badge-role">3DS Method</span>
                            </div>

                            <div class="form-grid">
                                <div class="form-group form-group-full">
                                    <label for="rest_threeDSMethodURL">URL del 3DS Method</label>
                                    <input
                                        id="rest_threeDSMethodURL"
                                        type="text"
                                        value="https://sis-d.redsys.es/sis-simulador-web/threeDsMethod.jsp">
                                </div>

                                <div class="form-group form-group-full">
                                    <label for="rest_threeDSMethodNotificationURL">URL de notificación del 3DS Method</label>
                                    <input
                                        id="rest_threeDSMethodNotificationURL"
                                        type="text"
                                        value="https://tu-dominio.com/notificacion-3ds-method">
                                </div>

                                <div class="form-group form-group-full">
                                    <label for="rest_threeDSServerTransID">threeDSServerTransID</label>
                                    <input id="rest_threeDSServerTransID" type="text" placeholder="UUID devuelto en el paso 1">
                                </div>

                                <div class="form-group">
                                    <label for="rest_method_extraKey">Etiqueta adicional</label>
                                    <input id="rest_method_extraKey" type="text" placeholder="Ej. merchantData">
                                </div>

                                <div class="form-group">
                                    <label for="rest_method_extraValue">Valor adicional</label>
                                    <input id="rest_method_extraValue" type="text">
                                </div>

                                <div class="form-group">
                                    <label class="switch-label">Enviar dato adicional</label>
                                    <label class="toggle-switch">
                                        <input id="rest_method_sendExtra" type="checkbox">
                                        <span class="toggle-slider"></span>
                                        <strong>No</strong>
                                    </label>
                                </div>

                                <div class="form-group form-group-full">
                                    <label for="rest_threeDSMethodDataPreview">Vista previa threeDSMethodData</label>
                                    <textarea id="rest_threeDSMethodDataPreview" rows="7" readonly></textarea>
                                </div>
                            </div>

                            <div class="form-actions form-actions-between">
                                <button id="btnBuildThreeDSMethodData" type="button" class="btn-secondary">
                                    Generar bloque
                                </button>

                                <button id="btnSubmit3DSMethod" type="button" class="btn-primary">
                                    Ejecutar 3DSMethod
                                </button>
                            </div>
                        </section>

                        <section class="form-card redsys-section" id="rest-step-auth" hidden>
                            <div class="section-title-inline">
                                <div>
                                    <h2>Paso 3 · Petición de autorización</h2>
                                    <p>
                                        Construcción de la petición de autorización REST con los datos de autenticación 3DSv2.
                                        Se reutilizan los datos principales del paso 1: comercio, terminal, pedido, importe, tarjeta o idOper.
                                    </p>
                                </div>

                                <span class="badge badge-warning">REST Auth</span>
                            </div>

                            <div class="form-help-box">
                                <strong>Importante:</strong>
                                antes de enviar la autorización, revisa que estén informados los datos principales:
                                comercio, terminal, pedido, importe, divisa y tarjeta o <strong>Ds_Merchant_idOper</strong>.
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="threeDS_protocolVersion">Versión protocolo 3DS</label>
                                    <small class="field-code">protocolVersion</small>
                                    <input id="threeDS_protocolVersion" type="text" value="2.2.0">
                                </div>

                                <div class="form-group">
                                    <label for="threeDS_serverTransID">threeDSServerTransID</label>
                                    <small class="field-code">threeDSServerTransID</small>
                                    <input id="threeDS_serverTransID" type="text" placeholder="Devuelto en iniciaPeticion">
                                </div>

                                <div class="form-group">
                                    <label for="threeDS_compInd">threeDSCompInd</label>
                                    <small class="field-code">threeDSCompInd</small>
                                    <select id="threeDS_compInd">
                                        <option value="N" selected>N - No ejecutado / no disponible</option>
                                        <option value="Y">Y - Ejecutado correctamente</option>
                                        <option value="U">U - Desconocido</option>
                                    </select>
                                </div>
                            </div>
                        </section>

                        <section class="form-card redsys-section" id="rest-step-challenge" hidden>
                            <div class="section-title-inline">
                                <div>
                                    <h2>Paso 4 · Ejecutar Challenge</h2>
                                    <p>Preparación de challenge 3DS v1/v2.</p>
                                </div>
                                <span class="badge badge-inactive">Pendiente</span>
                            </div>

                            <div class="empty-state compact">
                                <h3>Bloque pendiente de adaptar</h3>
                                <p>Lo integraremos después de dejar estable el inicio y el 3DSMethod.</p>
                            </div>
                        </section>

                        <section class="form-card redsys-section" id="rest-step-confirm" hidden>
                            <div class="section-title-inline">
                                <div>
                                    <h2>Paso 5 · Confirmación de autorización</h2>
                                    <p>Confirmación final tras challenge.</p>
                                </div>
                                <span class="badge badge-inactive">Pendiente</span>
                            </div>

                            <div class="empty-state compact">
                                <h3>Bloque pendiente de adaptar</h3>
                                <p>Lo añadiremos cuando tengamos conectado el bloque de autorización.</p>
                            </div>
                        </section>

                    </div>

                    <aside class="redsys-side">
                        <section class="form-card sticky-panel">
                            <div class="section-card-header">
                                <h2>Vista previa REST</h2>
                                <p>JSON construido según el paso seleccionado.</p>
                            </div>

                            <div class="preview-meta preview-meta-3">
                                <div>
                                    <span>Entorno</span>
                                    <strong id="preview_entorno">SIS-T</strong>
                                </div>

                                <div>
                                    <span>Paso</span>
                                    <strong id="preview_step">Inicio</strong>
                                </div>

                                <div>
                                    <span>Plantilla</span>
                                    <strong id="preview_template">—</strong>
                                </div>
                            </div>

                            <h3 class="preview-title">Payload</h3>
                            <pre id="restJsonPreview" class="json-preview">{}</pre>

                            <div style="margin-top: 22px;">
                                <h3 class="preview-title">Respuesta REST</h3>
                                <pre id="restResponsePreview" class="json-preview">{}</pre>
                            </div>
                        </section>
                    </aside>

                </div>

            </main>

            <?php include __DIR__ . '/../../includes/footer.php'; ?>

        </div>
    </div>

    <script src="<?= BASE_URL ?>js/redsys-rest.js"></script>

</body>

</html>