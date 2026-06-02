<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/app.php';

requireAccesoFormulario($pdo);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Redsys - Pagos programados - ecomPruebas</title>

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
                        <h1>Redsys - Pagos programados</h1>
                        <p>
                            Alta de una prueba de pago recurrente mediante redirección. Esta primera operación solicita la referencia/token de Redsys.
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
                    esta pantalla crea la operación inicial del pago programado. Se enviará
                    <strong>Ds_Merchant_Identifier = REQUIRED</strong>,
                    <strong>Ds_Merchant_COF_INI = S</strong> y
                    <strong>Ds_Merchant_COF_TYPE = R</strong>.
                    Las ejecuciones futuras las conectaremos después mediante REST/MIT.
                </section>

                <form method="POST" action="<?= BASE_URL ?>formularios/Redsys/procesar_pago_programado_redireccion.php" class="redsys-layout">

                    <div class="redsys-main">

                        <section class="form-card redsys-section">
                            <div class="section-title-inline">
                                <div>
                                    <h2>Datos del pago programado</h2>
                                    <p>Define la prueba recurrente y la planificación de cobros.</p>
                                </div>

                                <span class="badge badge-warning">Alta inicial</span>
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="nombre_programado">Nombre de la prueba</label>
                                    <input
                                        id="nombre_programado"
                                        type="text"
                                        name="nombre_programado"
                                        placeholder="Ej. Suscripción mensual demo"
                                        required>
                                </div>

                                <div class="form-group">
                                    <label for="amount">Importe inicial</label>
                                    <input
                                        id="amount"
                                        type="text"
                                        name="amount"
                                        value="1,00"
                                        required>
                                    <small class="field-hint">Puedes usar formato 1,00 o 100. Se enviará a Redsys en céntimos.</small>
                                </div>

                                <div class="form-group">
                                    <label for="modo_ejecucion">Tipo de recurrencia</label>
                                    <select id="modo_ejecucion" name="modo_ejecucion" required>
                                        <option value="programado" selected>Programada</option>
                                        <option value="manual">Manual bajo demanda</option>
                                    </select>
                                    <small class="field-hint">
                                        En modo manual podrás ejecutar cargos sucesivos cuando lo necesites desde el detalle.
                                    </small>
                                </div>

                                <div class="form-group recurring-programmed-field">
                                    <label for="periodicidad">Periodicidad</label>
                                    <select id="periodicidad" name="periodicidad">
                                        <option value="diaria">Diaria</option>
                                        <option value="semanal">Semanal</option>
                                        <option value="mensual" selected>Mensual</option>
                                    </select>
                                </div>

                                <div class="form-group recurring-programmed-field">
                                    <label for="numero_pagos">Número de pagos programados</label>
                                    <input
                                        id="numero_pagos"
                                        type="number"
                                        name="numero_pagos"
                                        min="1"
                                        max="60"
                                        value="3">
                                </div>

                                <div class="form-group recurring-programmed-field">
                                    <label for="fecha_inicio">Fecha de inicio</label>
                                    <input
                                        id="fecha_inicio"
                                        type="date"
                                        name="fecha_inicio">
                                    <small class="field-hint">Se usará para calcular las ejecuciones programadas futuras.</small>
                                </div>

                                <div class="form-group recurring-manual-field" hidden>
                                    <label for="max_ejecuciones">Límite de ejecuciones manuales</label>
                                    <input
                                        id="max_ejecuciones"
                                        type="number"
                                        name="max_ejecuciones"
                                        min="1"
                                        max="999"
                                        placeholder="Sin límite">
                                    <small class="field-hint">
                                        Opcional. Si lo dejas vacío, podrás ejecutar pagos manuales sin límite definido.
                                    </small>
                                </div>

                                <div class="form-group">
                                    <label for="currency">Divisa</label>
                                    <select id="currency" name="currency">
                                        <option value="978" selected>978 - Euros</option>
                                    </select>
                                </div>

                                <div class="form-group form-group-full">
                                    <label for="descripcion">Descripción / concepto</label>
                                    <input
                                        id="descripcion"
                                        type="text"
                                        name="descripcion"
                                        placeholder="Ej. Alta inicial de suscripción mensual de pruebas">
                                </div>
                            </div>
                        </section>

                        <section class="form-card redsys-section">
                            <div class="section-title-inline">
                                <div>
                                    <h2>Entorno y plantilla</h2>
                                    <p>Selecciona la plantilla de comercio que cargará FUC, terminal y contraseña.</p>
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

                                    <button type="submit" class="btn-primary redsys-action-btn">
                                        Crear pago programado
                                    </button>

                                    <a href="<?= BASE_URL ?>servicios/ver.php?id=1" class="btn-secondary-link redsys-action-btn">
                                        Cancelar
                                    </a>

                                    <small class="field-hint">
                                        Se redirigirá a Redsys para solicitar la referencia/token.
                                    </small>
                                </div>
                            </div>
                        </section>

                        <section class="form-card redsys-section">
                            <div class="section-title-inline">
                                <div>
                                    <h2>Datos de comercio</h2>
                                    <p>Estos campos se rellenan automáticamente con la plantilla seleccionada.</p>
                                </div>
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="merchant_code">Número comercio / FUC</label>
                                    <small class="field-code">&lt;Ds_Merchant_MerchantCode&gt;</small>
                                    <input id="merchant_code" type="text" name="merchant_code" required>
                                </div>

                                <div class="form-group">
                                    <label for="terminal">Terminal</label>
                                    <small class="field-code">&lt;Ds_Merchant_Terminal&gt;</small>
                                    <input id="terminal" type="text" name="terminal" required>
                                </div>

                                <div class="form-group">
                                    <div class="password-header-inline">
                                        <label for="secret_key">Contraseña</label>

                                        <div class="signature-selector-inline">
                                            <label class="signature-option-mini">
                                                <input type="radio" name="signature_type" value="sha256" checked>
                                                <span>SHA256</span>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="password-input-wrap">
                                        <input id="secret_key" type="password" name="secret_key" autocomplete="off" required>
                                        <button type="button" class="password-toggle-btn" title="Ver contraseña">👁</button>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="order_id">Id. de operación inicial</label>
                                    <small class="field-code">&lt;Ds_Merchant_Order&gt;</small>

                                    <div class="input-action-row">
                                        <input id="order_id" type="text" name="order_id" maxlength="12" required>
                                        <button id="btnGenerateOrder" type="button" class="btn-mini">
                                            Generar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </section>

                    </div>

                    <aside class="redsys-side">
                        <section class="form-card sticky-panel">
                            <div class="section-card-header">
                                <h2>Vista previa</h2>
                                <p>Parámetros principales que se enviarán en la operación inicial.</p>
                            </div>

                            <div class="preview-meta preview-meta-3">
                                <div>
                                    <span>Entorno</span>
                                    <strong id="preview_entorno">SIS-T</strong>
                                </div>

                                <div>
                                    <span>COF</span>
                                    <strong>Recurring</strong>
                                </div>

                                <div>
                                    <span>Estado</span>
                                    <strong>Pendiente token</strong>
                                </div>
                            </div>

                            <h3 class="preview-title">MerchantParameters</h3>
                            <pre id="jsonPreview" class="json-preview">{}</pre>
                        </section>
                    </aside>

                </form>

            </main>

            <?php include __DIR__ . '/../../includes/footer.php'; ?>

        </div>
    </div>

    <script src="<?= BASE_URL ?>js/pagos-programados-redireccion.js"></script>

</body>

</html>