(function () {
    const $ = (selector) => document.querySelector(selector);
    const $$ = (selector) => Array.from(document.querySelectorAll(selector));

    const products = {
        a: {
            name: 'Producto A',
            price: 1299
        },
        b: {
            name: 'Producto B',
            price: 3490
        },
        c: {
            name: 'Producto C',
            price: 599
        },
        d: {
            name: 'Producto D',
            price: 9990
        }
    };

    const state = {
        cart: {
            a: 0,
            b: 0,
            c: 0,
            d: 0
        },
        order: null,
        result: 'ok'
    };

    function formatAmount(cents) {
        return new Intl.NumberFormat('es-ES', {
            style: 'currency',
            currency: 'EUR'
        }).format(cents / 100);
    }

    function generateOrder() {
        const now = new Date();

        const year = String(now.getFullYear()).slice(-2);
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const hour = String(now.getHours()).padStart(2, '0');
        const minute = String(now.getMinutes()).padStart(2, '0');
        const second = String(now.getSeconds()).padStart(2, '0');

        return `${year}${month}${day}${hour}${minute}${second}`.slice(0, 12);
    }

    function getCartTotal() {
        return Object.entries(state.cart).reduce((total, [productId, qty]) => {
            return total + products[productId].price * qty;
        }, 0);
    }

    function getCartItems() {
        return Object.entries(state.cart)
            .filter(([, qty]) => qty > 0)
            .map(([productId, qty]) => ({
                id: productId,
                ...products[productId],
                qty,
                total: products[productId].price * qty
            }));
    }

    function renderCart() {
        const cartList = $('#cartList');
        const cartTotal = $('#cartTotal');

        if (!cartList || !cartTotal) {
            return;
        }

        const items = getCartItems();

        if (items.length === 0) {
            cartList.innerHTML = `
                <div class="empty-state compact">
                    <h3>Carrito vacío</h3>
                    <p>Añade algún producto para iniciar la simulación REST.</p>
                </div>
            `;
        } else {
            cartList.innerHTML = items.map((item) => `
                <div class="sim-cart-item">
                    <div>
                        <strong>${escapeHtml(item.name)}</strong>
                        <span>${item.qty} × ${formatAmount(item.price)}</span>
                    </div>
                    <strong>${formatAmount(item.total)}</strong>
                </div>
            `).join('');
        }

        cartTotal.textContent = formatAmount(getCartTotal());

        Object.keys(products).forEach((id) => {
            const qtyElement = $(`#qty-${id}`);

            if (qtyElement) {
                qtyElement.textContent = String(state.cart[id]);
            }
        });
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function setVisible(selector, visible) {
        const element = $(selector);

        if (element) {
            element.hidden = !visible;
        }
    }

    function buildSimplifiedRequest() {
        const total = getCartTotal();

        return {
            canal: 'REST',
            descripcion: 'El comercio prepara una petición desde su backend',
            pedido: state.order,
            importe: formatAmount(total),
            importe_redsys: String(total),
            moneda: '978 - EUR',
            tipo_operacion: '0 - Autorización',
            experiencia_cliente: 'El cliente permanece en la experiencia del comercio'
        };
    }

    function buildTechnicalRequest() {
        const total = getCartTotal();

        return {
            Ds_Merchant_MerchantCode: '999008881',
            Ds_Merchant_Terminal: '1',
            Ds_Merchant_TransactionType: '0',
            Ds_Merchant_Order: state.order,
            Ds_Merchant_Amount: String(total),
            Ds_Merchant_Currency: '978',
            Ds_Merchant_Pan: '454881******0003',
            Ds_Merchant_ExpiryDate: '4912',
            Ds_Merchant_CVV2: '***',
            Ds_Merchant_EMV3DS: {
                threeDSInfo: 'AuthenticationData',
                protocolVersion: '2.2.0',
                browserJavascriptEnabled: 'true',
                browserUserAgent: 'Datos del navegador del comprador',
                notificationURL: 'https://comercio.example/resultado'
            },
            Ds_SignatureVersion: 'HMAC_SHA256_V1',
            Ds_MerchantParameters: 'Base64(...)',
            Ds_Signature: 'Firma calculada con la clave del comercio'
        };
    }

    function buildResponseJson() {
        const total = getCartTotal();

        if (state.result === 'ko') {
            return {
                canal: 'REST',
                estado: 'KO',
                Ds_Response: '0180',
                mensaje: 'Operación rechazada por el banco emisor',
                Ds_Order: state.order,
                Ds_Amount: String(total),
                explicacion: 'El comercio recibe una respuesta denegada y muestra al cliente que el pago no ha sido autorizado.'
            };
        }

        if (state.result === '3ds') {
            return {
                canal: 'REST',
                estado: 'CHALLENGE',
                threeDSInfo: 'ChallengeRequest',
                mensaje: 'El banco requiere autenticación adicional',
                Ds_Order: state.order,
                Ds_Amount: String(total),
                siguiente_paso: 'Mostrar o redirigir al cliente al flujo de autenticación 3DS del banco.'
            };
        }

        return {
            canal: 'REST',
            estado: 'OK',
            Ds_Response: '0000',
            mensaje: 'Operación autorizada',
            Ds_Order: state.order,
            Ds_Amount: String(total),
            codigo_autorizacion: '123456',
            explicacion: 'El comercio recibe la autorización y muestra al cliente el resultado correcto.'
        };
    }

    function renderTechnicalBlocks() {
        const simplified = $('#simplifiedRequest');
        const technical = $('#technicalRequest');

        if (simplified) {
            simplified.textContent = JSON.stringify(buildSimplifiedRequest(), null, 2);
        }

        if (technical) {
            technical.textContent = JSON.stringify(buildTechnicalRequest(), null, 2);
        }
    }

    function setFlowProgress(stepNumber) {
        $$('#restFlowList li').forEach((li) => {
            const step = Number(li.dataset.step);

            li.classList.remove('done', 'active');

            if (step < stepNumber) {
                li.classList.add('done');
            } else if (step === stepNumber) {
                li.classList.add('active');
            }
        });
    }

    function renderResult() {
        const resultIcon = $('#resultIcon');
        const resultTitle = $('#resultTitle');
        const resultDescription = $('#resultDescription');
        const resultBadge = $('#resultBadge');
        const resultCode = $('#resultCode');
        const resultMessage = $('#resultMessage');
        const responseJson = $('#responseJson');
        const resultAmount = $('#resultAmount');
        const resultOrder = $('#resultOrder');

        const total = getCartTotal();

        if (resultAmount) {
            resultAmount.textContent = formatAmount(total);
        }

        if (resultOrder) {
            resultOrder.textContent = state.order || '—';
        }

        if (state.result === 'ko') {
            resultIcon.textContent = '×';
            resultIcon.className = 'sim-result-icon ko';

            resultTitle.textContent = 'Pago rechazado';
            resultDescription.textContent = 'La operación ha sido denegada en la simulación REST.';

            resultBadge.textContent = 'OPERACIÓN KO';
            resultBadge.className = 'badge badge-error';

            resultCode.textContent = '0180';
            resultMessage.textContent = 'Operación denegada';
        } else if (state.result === '3ds') {
            resultIcon.textContent = '!';
            resultIcon.className = 'sim-result-icon processing';

            resultTitle.textContent = 'Autenticación requerida';
            resultDescription.textContent = 'El banco solicita una validación adicional mediante 3DS.';

            resultBadge.textContent = 'REQUIERE 3DS';
            resultBadge.className = 'badge badge-warning';

            resultCode.textContent = '3DS';
            resultMessage.textContent = 'Challenge requerido';
        } else {
            resultIcon.textContent = '✓';
            resultIcon.className = 'sim-result-icon ok';

            resultTitle.textContent = 'Pago autorizado';
            resultDescription.textContent = 'La operación se ha autorizado correctamente en la simulación REST.';

            resultBadge.textContent = 'OPERACIÓN OK';
            resultBadge.className = 'badge badge-active';

            resultCode.textContent = '0000';
            resultMessage.textContent = 'Operación autorizada';
        }

        if (responseJson) {
            responseJson.textContent = JSON.stringify(buildResponseJson(), null, 2);
        }

        $$('.sim-toggle-group button').forEach((button) => {
            button.classList.toggle('active', button.dataset.result === state.result);
        });
    }

    function startRestSimulation() {
        const total = getCartTotal();

        if (total <= 0) {
            alert('Añade al menos un producto al carrito para iniciar la simulación.');
            return;
        }

        state.order = generateOrder();

        const bridgeAmount = $('#bridgeAmount');

        if (bridgeAmount) {
            bridgeAmount.textContent = formatAmount(total);
        }

        setVisible('#restBridge', true);
        setVisible('#restFlowSection', true);
        setVisible('#restTechnicalSection', true);
        setVisible('#restSystemsSection', true);
        setVisible('#restResultSection', true);

        renderTechnicalBlocks();
        renderResult();

        setFlowProgress(1);

        const sequence = [2, 3, 4, 5, 6];

        sequence.forEach((step, index) => {
            window.setTimeout(() => {
                setFlowProgress(step);
            }, 450 * (index + 1));
        });

        $('#restBridge')?.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }

    function restartSimulation() {
        state.order = null;
        state.result = 'ok';

        setVisible('#restBridge', false);
        setVisible('#restFlowSection', false);
        setVisible('#restTechnicalSection', false);
        setVisible('#restSystemsSection', false);
        setVisible('#restResultSection', false);

        setFlowProgress(1);
    }

    function clearCart() {
        Object.keys(state.cart).forEach((id) => {
            state.cart[id] = 0;
        });

        restartSimulation();
        renderCart();
    }

    function bindEvents() {
        $$('[data-action]').forEach((button) => {
            button.addEventListener('click', function () {
                const productId = button.dataset.productId;
                const action = button.dataset.action;

                if (!products[productId]) {
                    return;
                }

                if (action === 'plus') {
                    state.cart[productId] += 1;
                }

                if (action === 'minus') {
                    state.cart[productId] = Math.max(0, state.cart[productId] - 1);
                }

                restartSimulation();
                renderCart();
            });
        });

        $('#btnClearCart')?.addEventListener('click', clearCart);
        $('#btnPayRest')?.addEventListener('click', startRestSimulation);
        $('#btnRestartRestSim')?.addEventListener('click', restartSimulation);

        $$('.sim-toggle-group button').forEach((button) => {
            button.addEventListener('click', function () {
                state.result = button.dataset.result || 'ok';
                renderResult();
            });
        });

        $$('[data-copy-target]').forEach((button) => {
            button.addEventListener('click', async function () {
                const target = button.dataset.copyTarget;
                const element = document.getElementById(target);

                if (!element) {
                    return;
                }

                try {
                    await navigator.clipboard.writeText(element.textContent || '');
                    alert('Contenido copiado.');
                } catch (error) {
                    alert('No se pudo copiar el contenido.');
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindEvents();
        renderCart();
    });
})();