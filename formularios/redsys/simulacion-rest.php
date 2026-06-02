<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/app.php';

requireAccesoFormulario($pdo);

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Simulación REST - ecomPruebas</title>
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
                    <h1>Simulación de pago por REST</h1>
                    <p>
                        Simulación visual de un flujo e-commerce → backend del comercio → Redsys REST → banco emisor → resultado.
                        No lanza operaciones reales.
                    </p>
                </div>

                <div class="page-actions">
                    <a href="<?= BASE_URL ?>servicios/ver.php?id=1" class="btn-secondary-link">
                        Volver al servicio
                    </a>
                </div>
            </div>

            <section class="form-help-box">
                <strong>Modo simulación:</strong>
                esta pantalla explica de forma visual cómo funciona una integración REST. A diferencia de redirección,
                el cliente no viaja directamente al TPV, sino que el comercio prepara y envía una petición firmada desde su backend.
            </section>

            <section class="sim-layout">

                <div class="form-card sim-main-card">
                    <div class="sim-card-header-inline">
                        <div>
                            <h2>Tienda simulada</h2>
                            <p>Selecciona productos para construir el carrito de compra.</p>
                        </div>
                    </div>

                    <div class="sim-product-grid">
                        <article class="sim-product-card" data-product-id="a">
                            <div class="sim-product-icon">🧴</div>

                            <div class="sim-product-content">
                                <strong>Producto A</strong>
                                <span>12,99 €</span>
                            </div>

                            <div class="sim-product-actions">
                                <button type="button" data-action="minus" data-product-id="a">−</button>
                                <span id="qty-a">0</span>
                                <button type="button" data-action="plus" data-product-id="a">+</button>
                            </div>
                        </article>

                        <article class="sim-product-card" data-product-id="b">
                            <div class="sim-product-icon">🎧</div>

                            <div class="sim-product-content">
                                <strong>Producto B</strong>
                                <span>34,90 €</span>
                            </div>

                            <div class="sim-product-actions">
                                <button type="button" data-action="minus" data-product-id="b">−</button>
                                <span id="qty-b">0</span>
                                <button type="button" data-action="plus" data-product-id="b">+</button>
                            </div>
                        </article>

                        <article class="sim-product-card" data-product-id="c">
                            <div class="sim-product-icon">📦</div>

                            <div class="sim-product-content">
                                <strong>Producto C</strong>
                                <span>5,99 €</span>
                            </div>

                            <div class="sim-product-actions">
                                <button type="button" data-action="minus" data-product-id="c">−</button>
                                <span id="qty-c">0</span>
                                <button type="button" data-action="plus" data-product-id="c">+</button>
                            </div>
                        </article>

                        <article class="sim-product-card" data-product-id="d">
                            <div class="sim-product-icon">⌚</div>

                            <div class="sim-product-content">
                                <strong>Producto D</strong>
                                <span>99,90 €</span>
                            </div>

                            <div class="sim-product-actions">
                                <button type="button" data-action="minus" data-product-id="d">−</button>
                                <span id="qty-d">0</span>
                                <button type="button" data-action="plus" data-product-id="d">+</button>
                            </div>
                        </article>
                    </div>
                </div>

                <aside class="form-card sim-side-card">
                    <div class="sim-card-header-inline">
                        <div>
                            <h2>Carrito</h2>
                            <p>Resumen de productos seleccionados.</p>
                        </div>

                        <button type="button" id="btnClearCart" class="btn-secondary btn-small">
                            Vaciar
                        </button>
                    </div>

                    <div id="cartList" class="sim-cart-list"></div>

                    <div class="sim-total-box">
                        <span>Total</span>
                        <strong id="cartTotal">0,00 €</strong>
                    </div>

                    <button type="button" id="btnPayRest" class="btn-primary sim-full-btn">
                        Pagar por REST
                    </button>

                    <small class="field-hint">
                        Al pulsar “Pagar por REST” se mostrará cómo el comercio prepara la petición y recibe una respuesta.
                    </small>
                </aside>

            </section>

            <section id="restBridge" class="form-card sim-bridge" hidden>
                <div>
                    <h2>Preparando petición REST...</h2>
                    <p>
                        El backend del comercio genera los parámetros de la operación, crea la firma y envía la solicitud a Redsys.
                    </p>
                </div>

                <div class="sim-bridge-amount">
                    <span>Importe</span>
                    <strong id="bridgeAmount">0,00 €</strong>
                </div>
            </section>

            <section id="restFlowSection" class="sim-two-columns" hidden>

                <article class="form-card">
                    <div class="sim-card-header-inline">
                        <div>
                            <h2>Flujo REST explicado</h2>
                            <p>Representación sencilla de lo que ocurre por detrás.</p>
                        </div>
                    </div>

                    <div class="sim-flow-box">
                        <h3>Secuencia del pago</h3>

                        <ol id="restFlowList">
                            <li data-step="1">
                                <span></span>
                                <strong>Cliente pulsa pagar en la tienda</strong>
                            </li>
                            <li data-step="2">
                                <span></span>
                                <strong>El comercio prepara la petición REST</strong>
                            </li>
                            <li data-step="3">
                                <span></span>
                                <strong>La operación se firma con la clave del comercio</strong>
                            </li>
                            <li data-step="4">
                                <span></span>
                                <strong>Redsys valida la operación y la autenticación 3DS</strong>
                            </li>
                            <li data-step="5">
                                <span></span>
                                <strong>El banco emisor autoriza o rechaza</strong>
                            </li>
                            <li data-step="6">
                                <span></span>
                                <strong>El comercio recibe la respuesta y muestra el resultado</strong>
                            </li>
                        </ol>
                    </div>
                </article>

                <article class="form-card">
                    <div class="sim-card-header-inline">
                        <div>
                            <h2>REST vs Redirección</h2>
                            <p>Diferencia funcional para entender el modelo de integración.</p>
                        </div>
                    </div>

                    <div class="history-detail-grid">
                        <div>
                            <span>Redirección</span>
                            <strong>El cliente viaja al TPV</strong>
                        </div>

                        <div>
                            <span>REST</span>
                            <strong>El comercio llama a Redsys</strong>
                        </div>

                        <div>
                            <span>Control</span>
                            <strong>Mayor control técnico</strong>
                        </div>
                    </div>

                    <div class="form-help-box">
                        <strong>Idea clave:</strong>
                        en REST, la tienda o el backend del comercio construye la operación, la firma y se comunica con Redsys.
                        El cliente solo ve la experiencia que el comercio le presenta.
                    </div>
                </article>

            </section>

            <section id="restTechnicalSection" class="sim-two-columns" hidden>

                <article class="form-card">
                    <div class="sim-card-header-inline">
                        <div>
                            <h2>Request REST simplificado</h2>
                            <p>Versión entendible de la solicitud que prepara el comercio.</p>
                        </div>

                        <button type="button" class="btn-secondary btn-small" data-copy-target="simplifiedRequest">
                            Copiar
                        </button>
                    </div>

                    <div class="sim-data-block">
                        <label>Datos de la operación</label>
                        <pre id="simplifiedRequest">{}</pre>
                    </div>
                </article>

                <article class="form-card">
                    <div class="sim-card-header-inline">
                        <div>
                            <h2>Request técnico</h2>
                            <p>Ejemplo de parámetros que viajarían firmados a Redsys.</p>
                        </div>

                        <button type="button" class="btn-secondary btn-small" data-copy-target="technicalRequest">
                            Copiar
                        </button>
                    </div>

                    <div class="sim-data-block">
                        <label>MerchantParameters</label>
                        <pre id="technicalRequest">{}</pre>
                    </div>
                </article>

            </section>

            <section id="restSystemsSection" class="form-card sim-tpv-card" hidden>
                <div class="sim-card-header-inline">
                    <div>
                        <h2>Comunicación entre sistemas</h2>
                        <p>En REST, el pago se entiende mejor como una conversación entre sistemas.</p>
                    </div>
                </div>

                <div class="history-detail-grid">
                    <div>
                        <span>Cliente</span>
                        <strong>Compra y confirma el pago</strong>
                    </div>

                    <div>
                        <span>Backend comercio</span>
                        <strong>Firma y envía la petición</strong>
                    </div>

                    <div>
                        <span>Redsys REST</span>
                        <strong>Procesa la solicitud</strong>
                    </div>

                    <div>
                        <span>3DS / Banco</span>
                        <strong>Autentica y autoriza</strong>
                    </div>

                    <div>
                        <span>Respuesta</span>
                        <strong>OK, KO o requiere 3DS</strong>
                    </div>

                    <div>
                        <span>Comercio</span>
                        <strong>Muestra el resultado final</strong>
                    </div>
                </div>
            </section>

            <section id="restResultSection" class="form-card sim-result-card" hidden>
                <div class="sim-result-title-row">
                    <div class="sim-result-title-left">
                        <div id="resultIcon" class="sim-result-icon processing">↻</div>

                        <div class="sim-result-title-content">
                            <div class="sim-result-title-top">
                                <div class="sim-result-title-text">
                                    <h3 id="resultTitle">Resultado REST</h3>
                                    <p id="resultDescription">Selecciona el resultado esperado para visualizar la respuesta.</p>
                                </div>

                                <span id="resultBadge" class="badge badge-warning">SIMULACIÓN</span>
                            </div>

                            <div class="sim-result-title-actions">
                                <span class="sim-result-expected-label">Resultado esperado:</span>

                                <div class="sim-toggle-group">
                                    <button type="button" data-result="ok" class="active">OK</button>
                                    <button type="button" data-result="ko">KO</button>
                                    <button type="button" data-result="3ds">Requiere 3DS</button>
                                </div>

                                <button type="button" id="btnRestartRestSim" class="btn-secondary">
                                    Reiniciar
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
                            <strong id="resultAmount">0,00 €</strong>
                        </div>

                        <div class="sim-result-row">
                            <span>Pedido</span>
                            <strong id="resultOrder">—</strong>
                        </div>

                        <div class="sim-result-row">
                            <span>Canal</span>
                            <strong>REST</strong>
                        </div>

                        <div class="sim-result-row">
                            <span>Tipo operación</span>
                            <strong>0 - Autorización</strong>
                        </div>

                        <div class="sim-result-row">
                            <span>Firma</span>
                            <strong>HMAC_SHA256_V1 / HMAC_SHA512_V2</strong>
                        </div>
                    </div>

                    <div class="sim-result-panel">
                        <h4>Respuesta simulada</h4>

                        <div class="sim-result-row">
                            <span>Código</span>
                            <strong id="resultCode">0000</strong>
                        </div>

                        <div class="sim-result-row">
                            <span>Mensaje</span>
                            <strong id="resultMessage">Operación autorizada</strong>
                        </div>

                        <details class="sim-json-details">
                            <summary>Detalle técnico JSON</summary>
                            <pre id="responseJson">{}</pre>
                        </details>
                    </div>
                </div>
            </section>

        </main>

        <?php include __DIR__ . '/../../includes/footer.php'; ?>

    </div>
</div>

<script src="<?= BASE_URL ?>js/simulacion-rest.js"></script>

</body>
</html>