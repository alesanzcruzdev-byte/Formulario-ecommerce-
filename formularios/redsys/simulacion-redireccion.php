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
    <title>Simulación Redirección - ecomPruebas</title>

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
                        <h1>Simulación de pago por Redirección</h1>
                        <p>Simulación visual de un flujo e-commerce → TPV Redsys → resultado. No lanza operaciones reales.</p>
                    </div>

                    <a href="<?= BASE_URL ?>servicios/ver.php?id=1" class="btn-secondary-link">
                        Volver al servicio
                    </a>
                </div>

                <section class="form-help-box">
                    <strong>Modo simulación:</strong>
                    esta pantalla recrea el flujo de pago para explicar la experiencia de usuario y los parámetros enviados.
                    No firma ni envía operaciones a Redsys.
                </section>

                <section class="sim-layout" id="shop">
                    <div class="form-card sim-main-card">
                        <div class="section-card-header">
                            <h2>Tienda simulada</h2>
                            <p>Selecciona productos para construir el carrito de compra.</p>
                        </div>

                        <div class="sim-product-grid" id="productGrid"></div>
                    </div>

                    <aside class="form-card sim-side-card">
                        <div class="sim-card-header-inline">
                            <div>
                                <h2>Carrito</h2>
                                <p>Resumen de productos seleccionados.</p>
                            </div>

                            <button id="btnClearCart" type="button" class="btn-secondary btn-small">
                                Vaciar
                            </button>
                        </div>

                        <div class="sim-cart-list" id="cartList"></div>

                        <div class="sim-total-box">
                            <span>Total</span>
                            <strong id="cartTotal">0,00 €</strong>
                        </div>

                        <button id="btnGoPay" type="button" class="btn-primary sim-full-btn" disabled>
                            Pagar
                        </button>

                        <p class="field-hint">
                            Al pulsar “Pagar” se mostrará el TPV simulado dentro de esta misma página.
                        </p>
                    </aside>
                </section>

                <section class="form-card sim-bridge" id="bridge" hidden>
                    <div>
                        <h2>Preparando envío al TPV…</h2>
                        <p>Se preparan los parámetros de la operación simulada.</p>
                    </div>

                    <div class="sim-bridge-amount">
                        <span>Importe</span>
                        <strong id="bridgeAmount">0,00 €</strong>
                    </div>
                </section>

                <section id="tpv" hidden>

                    <div class="sim-two-columns">
                        <section class="form-card">
                            <div class="sim-card-header-inline">
                                <div>
                                    <h2>Parámetros enviados</h2>
                                    <p>Simulación de los campos que se enviarían al TPV.</p>
                                </div>

                                <button id="btnCopyB64" type="button" class="btn-secondary btn-small">
                                    Copiar
                                </button>
                            </div>

                            <div class="sim-data-block">
                                <label>Ds_SignatureVersion</label>
                                <pre>HMAC_SHA512_V2</pre>
                            </div>

                            <div class="sim-data-block">
                                <label>Ds_MerchantParameters Base64</label>
                                <pre id="mpBase64"></pre>
                            </div>

                            <div class="sim-data-block">
                                <label>Ds_Signature simulada</label>
                                <pre id="mpSignature"></pre>
                            </div>
                        </section>

                        <section class="form-card">
                            <div class="sim-card-header-inline">
                                <div>
                                    <h2>Parámetros decodificados</h2>
                                    <p>Vista legible del JSON enviado.</p>
                                </div>

                                <button id="btnCopyJson" type="button" class="btn-secondary btn-small">
                                    Copiar
                                </button>
                            </div>

                            <div class="sim-data-block">
                                <label>MerchantParameters</label>
                                <pre id="mpDecoded"></pre>
                            </div>
                        </section>
                    </div>

                    <section class="form-card sim-tpv-card">
                        <div class="sim-tpv-brand-bar">
                            <div class="sim-tpv-brand">
                                <img src="<?= BASE_URL ?>img/Comercia_Vertical_Color.png" alt="Comercia Global Payments">
                                <div>
                                    <h2>TPV Redsys (simulado)</h2>
                                    <p>Diseño inspirado en la pasarela por redirección.</p>
                                </div>
                            </div>
                        </div>

                        <div class="sim-tpv-layout">
                            <aside class="sim-operation-panel">
                                <h3>Datos de la operación</h3>

                                <div class="sim-operation-amount">
                                    <span>IMPORTE</span>
                                    <strong id="tpvAmountBig">0,00 €</strong>
                                </div>

                                <div class="sim-operation-row">
                                    <span>Comercio:</span>
                                    <strong id="tpvMerchantName">PRUEBAS NECOMPLUS (SPAIN)</strong>
                                </div>

                                <div class="sim-operation-row">
                                    <span>Terminal:</span>
                                    <strong id="tpvTerminalRef">999008881-1</strong>
                                </div>

                                <div class="sim-operation-row">
                                    <span>Pedido:</span>
                                    <strong id="tpvOrderRef">—</strong>
                                </div>

                                <div class="sim-operation-row">
                                    <span>Fecha:</span>
                                    <strong id="tpvDateRef">—</strong>
                                </div>
                            </aside>

                            <div class="sim-payment-panel">
                                <section class="sim-payment-section">
                                    <div class="sim-payment-header">
                                        <h3>Pagar con Tarjeta</h3>
                                        <span>VISA &nbsp; MC &nbsp; AMEX</span>
                                    </div>

                                    <div class="sim-saved-card">
                                        <div class="sim-payment-subtitle">Métodos de pago guardados</div>

                                        <label>
                                            <input checked id="paySaved" name="payMethod" type="radio" value="saved">
                                            <span>
                                                <strong>VISA</strong>
                                                ************0003 &nbsp; 12/49
                                            </span>
                                        </label>
                                    </div>

                                    <div class="sim-new-card">
                                        <div class="sim-payment-subtitle">Utilizar otra tarjeta</div>

                                        <label>
                                            <input id="payNew" name="payMethod" type="radio" value="new">
                                            <span>Utilizar/Añadir otra tarjeta</span>
                                        </label>

                                        <div id="newCardFields" class="sim-new-card-fields" hidden>
                                            <div class="form-group form-group-full">
                                                <label for="cardPan">Número de tarjeta</label>
                                                <input id="cardPan" type="text" placeholder="4111 1111 1111 1111">
                                            </div>

                                            <div class="form-grid">
                                                <div class="form-group">
                                                    <label for="cardExp">Caducidad MM/YY</label>
                                                    <input id="cardExp" type="text" placeholder="12/34">
                                                </div>

                                                <div class="form-group">
                                                    <label for="cardCvv">CVV</label>
                                                    <input id="cardCvv" type="text" placeholder="123">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-actions form-actions-between">
                                        <button id="btnCancelTpv" type="button" class="btn-secondary sim-btn-cancel">
                                            Cancelar
                                        </button>

                                        <button id="btnPayTpv" type="button" class="btn-primary sim-btn-pay" disabled>
                                            Pagar
                                        </button>
                                    </div>
                                </section>

                                <section class="sim-payment-section">
                                    <div class="sim-payment-header">
                                        <h3>Otras formas de pago</h3>
                                        <span>^</span>
                                    </div>

                                    <div class="sim-alt-payments">
                                        <button type="button" class="sim-alt-btn bizum">
                                            <img src="<?= BASE_URL ?>img/Bizum.png" alt="Bizum">

                                        </button>

                                        <button type="button" class="sim-alt-btn gpay">
                                            <img src="<?= BASE_URL ?>img/Google-Pay-logo.png" alt="Google Pay">

                                        </button>

                                        <button type="button" class="sim-alt-btn transfer">
                                            <span>Transferencia</span>
                                        </button>
                                    </div>
                                </section>
                            </div>
                        </div>
                    </section>

                    <section class="form-card sim-result-card" id="result" hidden>
                        <div class="section-card-header">
                            <h2>Resultado</h2>
                            <p>Resultado simulado de la operación.</p>
                        </div>

                        <div class="sim-flow-box">
                            <h3>Flujo del pago</h3>
                            <ol id="flow"></ol>
                        </div>

                        <div class="sim-result-summary">
                            <div class="sim-result-title-row">
                                <div class="sim-result-title-left">
                                    <div id="resultIcon" class="sim-result-icon">•</div>

                                    <div class="sim-result-title-content">
                                        <div class="sim-result-title-top">
                                            <div class="sim-result-title-text">
                                                <h3 id="resultTitle">Aún no se ha simulado ninguna operación</h3>
                                                <p id="resultSubtitle">Completa el pago en el TPV para ver el resultado.</p>
                                            </div>

                                            <span id="resultBadge" class="badge badge-inactive">— Estado</span>
                                        </div>

                                        <div class="sim-result-title-actions">
                                            <span class="sim-result-expected-label">Resultado esperado:</span>

                                            <div class="sim-toggle-group">
                                                <button id="btnModeOk" type="button">OK</button>
                                                <button id="btnModeKo" type="button">KO</button>
                                            </div>

                                            <button id="btnRetry" type="button" class="btn-secondary btn-small">
                                                Reintentar
                                            </button>

                                            <button id="btnBackShop" type="button" class="btn-secondary btn-small">
                                                Volver a tienda
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="sim-result-grid">
                                <div class="sim-result-panel">
                                    <h4>Resumen de la operación</h4>

                                    <div class="sim-result-row">
                                        <span>Importe</span>
                                        <strong id="resAmount">—</strong>
                                    </div>

                                    <div class="sim-result-row">
                                        <span>Pedido</span>
                                        <strong id="resOrder">—</strong>
                                    </div>

                                    <div class="sim-result-row">
                                        <span>Comercio</span>
                                        <strong id="resMerchant">—</strong>
                                    </div>

                                    <div class="sim-result-row">
                                        <span>Terminal</span>
                                        <strong id="resTerminal">—</strong>
                                    </div>

                                    <div class="sim-result-row">
                                        <span>Fecha</span>
                                        <strong id="resDate">—</strong>
                                    </div>
                                </div>

                                <div class="sim-result-panel">
                                    <h4>Respuesta</h4>

                                    <div class="sim-result-row">
                                        <span>Código</span>
                                        <strong id="resCode">—</strong>
                                    </div>

                                    <div class="sim-result-row">
                                        <span>Mensaje</span>
                                        <strong id="resMsg">—</strong>
                                    </div>

                                    <details class="sim-json-details">
                                        <summary>Detalle técnico JSON</summary>
                                        <pre id="resJson"></pre>
                                    </details>
                                </div>
                            </div>
                        </div>
                    </section>

                </section>

            </main>

            <?php include __DIR__ . '/../../includes/footer.php'; ?>

        </div>
    </div>

    <script src="<?= BASE_URL ?>js/simulacion-redireccion.js"></script>

</body>

</html>