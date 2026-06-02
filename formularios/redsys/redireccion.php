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
    <title>Redsys - Redsys Redirección</title>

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
                        <h1>Redsys - Redsys Redirección</h1>
                        <p>
                            Formulario de pruebas para operaciones por redirección. Los campos opcionales vacíos no se incluirán en los parámetros enviados.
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

                <div class="redsys-layout">
                    <div class="redsys-main">

                        <section class="form-card redsys-section">
                            <div class="section-card-header">
                                <h2>Entorno, plantilla y acciones</h2>
                                <p>Selecciona el entorno y una plantilla base de configuración.</p>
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

                                    <label class="radio-line">
                                        <input type="radio" name="entorno" value="SIS-I">
                                        <span>Integración (SIS-I)</span>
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

                                    <button id="btnPrepararOperacion" type="button" class="btn-primary redsys-action-btn">
                                        Preparar operación
                                    </button>

                                    <button id="btnResetFormulario" type="button" class="btn-secondary redsys-action-btn">
                                        Reiniciar formulario
                                    </button>
                                </div>
                            </div>
                        </section>

                        <section class="form-card redsys-section">
                            <div class="section-card-header">
                                <h2>Tipo de operación</h2>
                                <p>Aplica perfiles para autocompletar parámetros según la modalidad.</p>
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="operation_profile">Modalidad</label>
                                    <select id="operation_profile">
                                        <option value="card" selected>Tarjeta estándar</option>
                                        <option value="bizum">Bizum</option>
                                        <option value="paygold">Paygold</option>
                                        <option value="transfer">Transferencia</option>
                                        <option value="domiciliation">Domiciliación</option>
                                    </select>
                                    <small id="operation_hint" class="field-hint">
                                        Perfil: Tarjeta estándar. No se autocompleta ningún campo opcional.
                                    </small>
                                </div>

                                <div class="operation-changes-box">
                                    <h3>Cambios automáticos</h3>
                                    <ul id="operation_changes">
                                        <li>Ninguno</li>
                                    </ul>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button id="apply_profile" type="button" class="btn-primary">
                                    Aplicar perfil
                                </button>

                                <button id="reset_profile" type="button" class="btn-secondary">
                                    Revertir cambios
                                </button>
                            </div>
                        </section>

                        <section class="form-card redsys-section">
                            <div class="section-title-inline">
                                <div>
                                    <h2>Datos obligatorios</h2>
                                    <p>Parámetros mínimos requeridos para preparar una operación Redsys.</p>
                                </div>
                                <span class="badge badge-warning">Requerido</span>
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="ds_merchantCode">Número comercio (FUC)</label>
                                    <small class="field-code">&lt;Ds_Merchant_MerchantCode&gt;</small>
                                    <input id="ds_merchantCode" type="text" placeholder="Ej. 223108853">
                                </div>

                                <div class="form-group">
                                    <label for="ds_terminal">Terminal</label>
                                    <small class="field-code">&lt;Ds_Merchant_Terminal&gt;</small>
                                    <input id="ds_terminal" type="text" placeholder="Ej. 1">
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

                                    <input id="ds_secret" type="password" autocomplete="off">

                                </div>

                                <div class="form-group">
                                    <label for="ds_transactionType">Tipo de operación</label>
                                    <small class="field-code">&lt;Ds_Merchant_TransactionType&gt;</small>
                                    <select id="ds_transactionType">
                                        <option value="0">0 - Autorización</option>
                                        <option value="1">1 - Preautorización</option>
                                        <option value="3">3 - Devolución</option>
                                        <option value="7">7 - Autenticación</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="order">Id. de operación</label>
                                    <small class="field-code">&lt;Ds_Merchant_Order&gt;</small>
                                    <div class="input-action-row">
                                        <input id="order" type="text" maxlength="12" inputmode="numeric">
                                        <button id="btnRenewOrder" type="button" class="btn-mini">Renovar</button>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="amount">Importe</label>
                                    <small class="field-code">&lt;Ds_Merchant_Amount&gt;</small>
                                    <input id="amount" type="text" value="100" placeholder="Ej. 1000">
                                    <small class="field-hint">De momento se informa en céntimos. Más adelante podemos aceptar 12,25 y convertir a 1225.</small>
                                </div>

                                <div class="form-group">
                                    <label for="ds_currency">Divisa</label>
                                    <small class="field-code">&lt;Ds_Merchant_Currency&gt;</small>
                                    <select id="ds_currency">
                                        <option value="978" selected>978 - Euros</option>
                                        <option value="840">840 - USD</option>
                                    </select>
                                </div>
                            </div>
                        </section>

                        <section class="form-card redsys-section">
                            <details>
                                <summary class="redsys-details-summary">
                                    <span>Datos opcionales</span>
                                    <strong>Los campos vacíos no se incluirán en MerchantParameters</strong>
                                </summary>

                                <div class="details-content">
                                    <div class="form-grid">
                                        <div class="form-group">
                                            <label>Idioma</label>
                                            <small class="field-code">&lt;Ds_Merchant_ConsumerLanguage&gt;</small>
                                            <select data-ds="Ds_Merchant_ConsumerLanguage">
                                                <option value="">Ninguno</option>
                                                <option value="001">Español</option>
                                                <option value="002">Inglés</option>
                                                <option value="004">Francés</option>
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label>Nombre del comercio</label>
                                            <small class="field-code">&lt;Ds_Merchant_MerchantName&gt;</small>
                                            <input type="text" data-ds="Ds_Merchant_MerchantName">
                                        </div>

                                        <div class="form-group form-group-full">
                                            <label>URL de notificación</label>
                                            <small class="field-code">&lt;Ds_Merchant_MerchantURL&gt;</small>
                                            <input type="url" data-ds="Ds_Merchant_MerchantURL" value="https://ecompruebas.org/proyectos/ecompruebas/resultado/notificacion_redsys.php">
                                        </div>

                                        <div class="form-group">
                                            <label>Personalización</label>
                                            <small class="field-code">&lt;Ds_Merchant_PersoCode&gt;</small>
                                            <input type="text" data-ds="Ds_Merchant_PersoCode">
                                        </div>

                                        <div class="form-group form-group-full">
                                            <label>Descripción del producto</label>
                                            <small class="field-code">&lt;Ds_Merchant_ProductDescription&gt;</small>
                                            <textarea rows="2" data-ds="Ds_Merchant_ProductDescription"></textarea>
                                        </div>

                                        <div class="form-group">
                                            <label>URL retorno OK</label>
                                            <small class="field-code">&lt;Ds_Merchant_UrlOK&gt;</small>
                                            <input type="url" data-ds="Ds_Merchant_UrlOK" value="https://ecompruebas.org/proyectos/ecompruebas/resultado/ok.php">
                                        </div>

                                        <div class="form-group">
                                            <label>URL retorno KO</label>
                                            <small class="field-code">&lt;Ds_Merchant_UrlKO&gt;</small>
                                            <input type="url" data-ds="Ds_Merchant_UrlKO" value="https://ecompruebas.org/proyectos/ecompruebas/resultado/ko.php">
                                        </div>

                                        <div class="form-group">
                                            <label>Tipo de pago</label>
                                            <small class="field-code">&lt;Ds_Merchant_DirectPayment&gt;</small>
                                            <select data-ds="Ds_Merchant_DirectPayment">
                                                <option value="">Ninguno</option>
                                                <option value="True">True</option>
                                                <option value="False">False</option>
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label>Nombre completo del titular</label>
                                            <small class="field-code">&lt;Ds_Merchant_Titular&gt;</small>
                                            <input type="text" data-ds="Ds_Merchant_Titular">
                                        </div>

                                        <div class="form-group form-group-full">
                                            <label>Métodos de pago</label>
                                            <small class="field-code">&lt;Ds_Merchant_PayMethods&gt;</small>
                                            <input id="ds_paymethods" type="text" data-ds="Ds_Merchant_PayMethods" placeholder="Ej. z para Bizum">
                                        </div>

                                        <div class="form-group">
                                            <label>Teléfono Bizum</label>
                                            <small class="field-code">&lt;Ds_Merchant_Bizum_MobileNumber&gt;</small>
                                            <input id="ds_bizum_mobile" type="text" data-ds="Ds_Merchant_Bizum_MobileNumber">
                                        </div>

                                        <div class="form-group">
                                            <label>Descriptor flexible</label>
                                            <small class="field-code">&lt;Ds_Merchant_MerchantDescriptor&gt;</small>
                                            <input type="text" data-ds="Ds_Merchant_MerchantDescriptor">
                                        </div>

                                        <div class="form-group">
                                            <label>Información del módulo</label>
                                            <small class="field-code">&lt;Ds_Merchant_Module&gt;</small>
                                            <input type="text" data-ds="Ds_Merchant_Module">
                                        </div>

                                        <div class="form-group">
                                            <label>Operación OTA inicial</label>
                                            <small class="field-code">&lt;Ds_Merchant_OTA&gt;</small>
                                            <input type="text" data-ds="Ds_Merchant_OTA">
                                        </div>

                                        <div class="form-group">
                                            <label>Fraccionamiento</label>
                                            <small class="field-code">&lt;Ds_Merchant_PartialPayment&gt;</small>
                                            <input type="text" data-ds="Ds_Merchant_PartialPayment">
                                        </div>

                                        <div class="form-group">
                                            <label>Tipo de fraccionamiento</label>
                                            <small class="field-code">&lt;Ds_Merchant_PartialPaymentType&gt;</small>
                                            <input type="text" data-ds="Ds_Merchant_PartialPaymentType">
                                        </div>

                                        <div class="form-group">
                                            <label>Recibir dirección de envío PayPal</label>
                                            <small class="field-code">&lt;Ds_Merchant_ShippingAddressPyp&gt;</small>
                                            <input type="text" data-ds="Ds_Merchant_ShippingAddressPyp">
                                        </div>

                                        <div class="form-group">
                                            <label>Código tributo a pagar</label>
                                            <small class="field-code">&lt;Ds_Merchant_Tax_Reference&gt;</small>
                                            <input type="text" data-ds="Ds_Merchant_Tax_Reference">
                                        </div>

                                        <div class="form-group form-group-full">
                                            <label>Datos adicionales</label>
                                            <small class="field-code">&lt;Ds_Merchant_MerchantData&gt;</small>
                                            <textarea rows="2" data-ds="Ds_Merchant_MerchantData" placeholder="Opcional: texto libre o JSON si aplica"></textarea>
                                        </div>

                                        <div class="form-group form-group-full">
                                            <div class="form-help-box">
                                                <strong>Tokenización / pagos recurrentes:</strong>
                                                para solicitar una nueva referencia/token, informa
                                                <strong>Identifier = REQUIRED</strong>,
                                                <strong>COF_INI = S</strong> y
                                                <strong>COF_TYPE = R</strong>.
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label for="ds_identifier">Identificador / referencia Redsys</label>
                                            <small class="field-code">&lt;Ds_Merchant_Identifier&gt;</small>
                                            <input
                                                id="ds_identifier"
                                                type="text"
                                                data-ds="Ds_Merchant_Identifier"
                                                placeholder="Ej. REQUIRED para solicitar token">
                                            <small class="field-hint">
                                                Usa REQUIRED para que Redsys genere una nueva referencia/token.
                                            </small>
                                        </div>

                                        <div class="form-group">
                                            <label for="ds_cof_ini">Inicio COF</label>
                                            <small class="field-code">&lt;Ds_Merchant_COF_INI&gt;</small>
                                            <select id="ds_cof_ini" data-ds="Ds_Merchant_COF_INI">
                                                <option value="">Ninguno</option>
                                                <option value="S">S - Primera operación COF</option>
                                                <option value="N">N - Operación COF sucesiva</option>
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label for="ds_cof_type">Tipo COF</label>
                                            <small class="field-code">&lt;Ds_Merchant_COF_TYPE&gt;</small>
                                            <select id="ds_cof_type" data-ds="Ds_Merchant_COF_TYPE">
                                                <option value="">Ninguno</option>
                                                <option value="R">R - Recurrente / suscripción</option>
                                                <option value="C">C - Credenciales almacenadas / otros</option>
                                                <option value="I">I - Incremental</option>
                                                <option value="H">H - No show / hotel</option>
                                                <option value="M">M - Diferido</option>
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label for="ds_cof_txnid">COF Txnid</label>
                                            <small class="field-code">&lt;Ds_Merchant_COF_TXNID&gt;</small>
                                            <input
                                                id="ds_cof_txnid"
                                                type="text"
                                                data-ds="Ds_Merchant_COF_TXNID"
                                                placeholder="Devuelto por Redsys en la primera operación COF">
                                        </div>

                                        <div class="form-group form-group-full">
                                            <button type="button" id="btnPrepareRecurringToken" class="btn-secondary">
                                                Preparar tokenización recurrente
                                            </button>
                                        </div>

                                    </div>

                                    <div class="future-ds-panel">
                                        <div>
                                            <h3>Campos DS adicionales</h3>
                                            <p>Permite añadir pares DS / Valor sin tocar código. Solo se enviarán si ambos campos tienen valor.</p>
                                        </div>

                                        <button id="btnAddFutureDs" type="button" class="btn-secondary btn-square" title="Añadir campo DS">
                                            +
                                        </button>
                                    </div>

                                    <div id="futureDsContainer" class="future-ds-container"></div>
                                </div>
                            </details>
                        </section>

                    </div>

                    <aside class="redsys-side">
                        <section class="form-card redsys-section sticky-panel">
                            <div class="section-card-header">
                                <h2>Vista previa</h2>
                                <p>Parámetros preparados antes de firmar.</p>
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
                                    <span>Perfil</span>
                                    <strong id="preview_profile">Tarjeta estándar</strong>
                                </div>
                            </div>

                            <h3 class="preview-title">MerchantParameters</h3>
                            <pre id="merchant_preview" class="json-preview">{}</pre>

                            <div class="form-help-box">
                                <strong>Siguiente fase:</strong>
                                este JSON se enviará a PHP para generar Ds_MerchantParameters y Ds_Signature con la librería de Redsys.
                            </div>
                        </section>
                    </aside>
                </div>

                <!--Formulario oculto-->
                <form id="redsysSubmitForm" method="POST" action="<?= BASE_URL ?>formularios/Redsys/procesar_redireccion.php" style="display:none;">
                    <input type="hidden" name="merchant_json" id="merchant_json">
                    <input type="hidden" name="ds_secret_post" id="ds_secret_post">
                    <input type="hidden" name="signature_type_post" id="signature_type_post">
                    <input type="hidden" name="entorno_post" id="entorno_post">
                </form>

            </main>

            <?php include __DIR__ . '/../../includes/footer.php'; ?>

        </div>
    </div>

    <script src="<?= BASE_URL ?>js/redsys-redireccion.js"></script>

</body>

</html>