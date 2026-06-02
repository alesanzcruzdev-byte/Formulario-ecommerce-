(function () {
    const $ = (id) => document.getElementById(id);

    const merchantDemo = {
        name: 'PRUEBAS NECOMPLUS (SPAIN)',
        fuc: '999008881',
        terminal: '1',
        currency: 'EUR'
    };

    const products = [
        { id: 'p1', name: 'Producto A', priceCents: 1299, icon: '🧴' },
        { id: 'p2', name: 'Producto B', priceCents: 3490, icon: '🎧' },
        { id: 'p3', name: 'Producto C', priceCents: 599, icon: '📦' },
        { id: 'p4', name: 'Producto D', priceCents: 9990, icon: '⌚' }
    ];

    const state = {
        mode: 'ok',
        cart: new Map(),
        order: null,
        lastSimulation: null
    };

    function formatEUR(cents) {
        const value = (Number(cents || 0) / 100).toFixed(2).replace('.', ',');
        return `${value} €`;
    }

    function nowEs() {
        const d = new Date();

        return d.toLocaleDateString('es-ES') + ' ' +
            d.toLocaleTimeString('es-ES', {
                hour: '2-digit',
                minute: '2-digit'
            });
    }

    function sleep(ms) {
        return new Promise((resolve) => setTimeout(resolve, ms));
    }

    function scrollToId(id) {
        const element = $(id);

        if (!element) {
            return;
        }

        element.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }

    function toBase64Utf8(value) {
        return btoa(unescape(encodeURIComponent(value)));
    }

    function copyToClipboard(text) {
        if (!text) {
            return;
        }

        if (navigator.clipboard) {
            navigator.clipboard.writeText(text);
            return;
        }

        const textarea = document.createElement('textarea');
        textarea.value = text;
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        textarea.remove();
    }

    function generateOrder() {
        return String(Math.floor(10000000 + Math.random() * 90000000));
    }

    function cartTotalCents() {
        let total = 0;

        for (const [productId, quantity] of state.cart.entries()) {
            const product = products.find((item) => item.id === productId);

            if (product) {
                total += product.priceCents * quantity;
            }
        }

        return total;
    }

    function buildFakeSignature(base64Params) {
        return toBase64Utf8('SIMULATED_SIGNATURE_' + base64Params.slice(0, 32));
    }

    function buildMerchantParams() {
        const total = cartTotalCents();

        if (!state.order) {
            state.order = generateOrder();
        }

        return {
            Ds_Merchant_Amount: String(total),
            Ds_Merchant_Order: state.order,
            Ds_Merchant_MerchantCode: merchantDemo.fuc,
            Ds_Merchant_Terminal: merchantDemo.terminal,
            Ds_Merchant_Currency: '978',
            Ds_Merchant_TransactionType: '0',
            Ds_Merchant_MerchantName: merchantDemo.name,
            Ds_Merchant_MerchantURL: 'https://demo.local/notify',
            Ds_Merchant_UrlOK: 'https://demo.local/ok',
            Ds_Merchant_UrlKO: 'https://demo.local/ko'
        };
    }

    function hideSimulationBlocks() {
        if ($('bridge')) $('bridge').hidden = true;
        if ($('tpv')) $('tpv').hidden = true;
        if ($('result')) $('result').hidden = true;
    }

    function showTpvBlocks() {
        if ($('bridge')) $('bridge').hidden = false;
        if ($('tpv')) $('tpv').hidden = false;
    }

    function buildModeResponse() {
        const total = cartTotalCents();

        if (!state.order) {
            state.order = generateOrder();
        }

        const ok = state.mode === 'ok';

        return ok
            ? {
                ok: true,
                code: '0000',
                message: 'Operación autorizada',
                order: state.order,
                amount: total,
                ts: new Date().toISOString()
            }
            : {
                ok: false,
                code: '0180',
                message: 'Operación rechazada',
                order: state.order,
                amount: total,
                ts: new Date().toISOString()
            };
    }

    function refreshResultPreview() {
        if (!state.lastSimulation) {
            return;
        }

        const preview = buildModeResponse();
        state.lastSimulation = preview;
        setResultUI(preview);
    }

    function renderProducts() {
        const grid = $('productGrid');

        if (!grid) {
            return;
        }

        grid.innerHTML = products.map((product) => {
            const quantity = state.cart.get(product.id) || 0;

            return `
                <article class="sim-product-card">
                    <div class="sim-product-icon">${product.icon}</div>

                    <div class="sim-product-content">
                        <strong>${product.name}</strong>
                        <span>${formatEUR(product.priceCents)}</span>
                    </div>

                    <div class="sim-product-actions">
                        <button type="button" data-act="dec" data-id="${product.id}">−</button>
                        <span>${quantity}</span>
                        <button type="button" data-act="inc" data-id="${product.id}">+</button>
                    </div>
                </article>
            `;
        }).join('');

        grid.onclick = function (event) {
            const button = event.target.closest('button');

            if (!button) {
                return;
            }

            const action = button.dataset.act;
            const id = button.dataset.id;

            if (!action || !id) {
                return;
            }

            const currentQuantity = state.cart.get(id) || 0;

            if (action === 'inc') {
                state.cart.set(id, currentQuantity + 1);
            }

            if (action === 'dec') {
                const nextQuantity = Math.max(0, currentQuantity - 1);

                if (nextQuantity === 0) {
                    state.cart.delete(id);
                } else {
                    state.cart.set(id, nextQuantity);
                }
            }

            renderAll();
        };
    }

    function renderCart() {
        const list = $('cartList');
        const totalElement = $('cartTotal');
        const payButton = $('btnGoPay');
        const total = cartTotalCents();

        if (totalElement) {
            totalElement.textContent = formatEUR(total);
        }

        if (payButton) {
            payButton.disabled = total <= 0;
        }

        if (!list) {
            return;
        }

        if (state.cart.size === 0) {
            list.innerHTML = '<p class="field-hint">Carrito vacío</p>';
            return;
        }

        list.innerHTML = Array.from(state.cart.entries()).map(([productId, quantity]) => {
            const product = products.find((item) => item.id === productId);

            if (!product) {
                return '';
            }

            const lineTotal = product.priceCents * quantity;

            return `
                <div class="sim-cart-item">
                    <div>
                        <strong>${product.name}</strong>
                        <span>${quantity} × ${formatEUR(product.priceCents)}</span>
                    </div>

                    <strong>${formatEUR(lineTotal)}</strong>
                </div>
            `;
        }).join('');
    }

    function renderMerchantParamCards() {
        const params = buildMerchantParams();
        const json = JSON.stringify(params, null, 2);
        const base64 = toBase64Utf8(json);
        const signature = buildFakeSignature(base64);

        if ($('mpBase64')) {
            $('mpBase64').textContent = base64;
        }

        if ($('mpDecoded')) {
            $('mpDecoded').textContent = json;
        }

        if ($('mpSignature')) {
            $('mpSignature').textContent = signature;
        }

        renderTpvGateway();
    }

    function renderTpvGateway() {
        const total = cartTotalCents();

        if ($('tpvAmountBig')) {
            $('tpvAmountBig').textContent = formatEUR(total);
        }

        if ($('tpvMerchantName')) {
            $('tpvMerchantName').textContent = merchantDemo.name;
        }

        if ($('tpvTerminalRef')) {
            $('tpvTerminalRef').textContent = `${merchantDemo.fuc}-${merchantDemo.terminal}`;
        }

        if ($('tpvOrderRef')) {
            $('tpvOrderRef').textContent = state.order || '—';
        }

        if ($('tpvDateRef')) {
            $('tpvDateRef').textContent = nowEs();
        }

        updatePayButtonState();
    }

    function updatePayButtonState() {
        const button = $('btnPayTpv');

        if (!button) {
            return;
        }

        const saved = $('paySaved')?.checked;
        const useNew = $('payNew')?.checked;

        if (saved) {
            button.disabled = cartTotalCents() <= 0;
            return;
        }

        if (useNew) {
            const pan = ($('cardPan')?.value || '').replace(/\s+/g, '');
            const exp = ($('cardExp')?.value || '').trim();
            const cvv = ($('cardCvv')?.value || '').trim();

            button.disabled = !(
                cartTotalCents() > 0 &&
                pan.length >= 12 &&
                exp.length >= 4 &&
                cvv.length >= 3
            );

            return;
        }

        button.disabled = true;
    }

    function setMode(mode) {
        state.mode = mode;

        const okButton = $('btnModeOk');
        const koButton = $('btnModeKo');

        if (okButton) {
            okButton.classList.toggle('active', mode === 'ok');
        }

        if (koButton) {
            koButton.classList.toggle('active', mode === 'ko');
        }

        if (state.lastSimulation) {
            refreshResultPreview();
        }
    }

    function renderFlow(steps, activeIndex = -1) {
        const flow = $('flow');

        if (!flow) {
            return;
        }

        flow.innerHTML = steps.map((step, index) => {
            const done = index < activeIndex;
            const active = index === activeIndex;

            let statusClass = 'pending';

            if (done) {
                statusClass = 'done';
            }

            if (active) {
                statusClass = 'active';
            }

            return `
                <li class="${statusClass}">
                    <span></span>
                    <strong>${step}</strong>
                </li>
            `;
        }).join('');
    }

    function showResultSection() {
        const result = $('result');

        if (result) {
            result.hidden = false;
        }
    }

    function setProcessingUI() {
        if ($('resultIcon')) {
            $('resultIcon').textContent = '⏳';
            $('resultIcon').className = 'sim-result-icon processing';
        }

        if ($('resultBadge')) {
            $('resultBadge').className = 'badge badge-warning';
            $('resultBadge').textContent = 'Procesando';
        }

        if ($('resultTitle')) {
            $('resultTitle').textContent = 'Procesando pago…';
        }

        if ($('resultSubtitle')) {
            $('resultSubtitle').textContent = 'Sigue el flujo transaccional paso a paso.';
        }

        if ($('resCode')) {
            $('resCode').textContent = '—';
        }

        if ($('resMsg')) {
            $('resMsg').textContent = '—';
        }

        if ($('resJson')) {
            $('resJson').textContent = '';
        }
    }

    function setResultUI(response) {
        const ok = !!response.ok;

        if ($('resultIcon')) {
            $('resultIcon').textContent = ok ? '✓' : '✕';
            $('resultIcon').className = ok ? 'sim-result-icon ok' : 'sim-result-icon ko';
        }

        if ($('resultBadge')) {
            $('resultBadge').className = ok ? 'badge badge-active' : 'badge badge-error';
            $('resultBadge').textContent = ok ? 'Operación OK' : 'Operación KO';
        }

        if ($('resultTitle')) {
            $('resultTitle').textContent = ok ? 'Pago autorizado' : 'Pago rechazado';
        }

        if ($('resultSubtitle')) {
            $('resultSubtitle').textContent = ok
                ? 'La operación se ha completado correctamente en la simulación.'
                : 'La operación ha sido rechazada en la simulación.';
        }

        if ($('resAmount')) {
            $('resAmount').textContent = formatEUR(response.amount || 0);
        }

        if ($('resOrder')) {
            $('resOrder').textContent = response.order || '—';
        }

        if ($('resMerchant')) {
            $('resMerchant').textContent = merchantDemo.name;
        }

        if ($('resTerminal')) {
            $('resTerminal').textContent = `${merchantDemo.fuc}-${merchantDemo.terminal}`;
        }

        if ($('resDate')) {
            $('resDate').textContent = nowEs();
        }

        if ($('resCode')) {
            $('resCode').textContent = response.code || '—';
        }

        if ($('resMsg')) {
            $('resMsg').textContent = response.message || '—';
        }

        if ($('resJson')) {
            $('resJson').textContent = JSON.stringify(response, null, 2);
        }
    }

    async function simulatePayment() {
        const total = cartTotalCents();

        if (total <= 0) {
            return;
        }

        const button = $('btnPayTpv');

        if (button) {
            button.disabled = true;
        }

        showResultSection();
        setProcessingUI();
        scrollToId('result');

        const steps = [
            'Cliente confirma el pago',
            'Se validan datos de tarjeta',
            'Se genera solicitud a Redsys',
            'Redsys autoriza o rechaza',
            'Se muestra resultado al cliente'
        ];

        renderFlow(steps, -1);

        renderFlow(steps, 0);
        await sleep(600);

        renderFlow(steps, 1);
        await sleep(700);

        renderFlow(steps, 2);
        await sleep(800);

        renderFlow(steps, 3);
        await sleep(800);

        const response = buildModeResponse();
        state.lastSimulation = response;

        renderFlow(steps, 4);
        await sleep(400);

        setResultUI(response);
        renderTpvGateway();

        await sleep(300);

        if (button) {
            button.disabled = false;
        }
    }

    function renderAll() {
        renderProducts();
        renderCart();

        const tpv = $('tpv');

        if (tpv && !tpv.hidden) {
            renderMerchantParamCards();
        } else {
            updatePayButtonState();
        }
    }

    function bindEvents() {
        $('btnCopyB64')?.addEventListener('click', function () {
            copyToClipboard($('mpBase64')?.textContent || '');
        });

        $('btnCopyJson')?.addEventListener('click', function () {
            copyToClipboard($('mpDecoded')?.textContent || '');
        });

        $('btnRetry')?.addEventListener('click', function () {
            scrollToId('tpv');
        });

        $('btnBackShop')?.addEventListener('click', function () {
            hideSimulationBlocks();
            scrollToId('shop');
        });

        $('btnClearCart')?.addEventListener('click', function () {
            state.cart.clear();
            state.lastSimulation = null;
            hideSimulationBlocks();
            renderAll();
        });

        $('btnGoPay')?.addEventListener('click', async function () {
            if (cartTotalCents() <= 0) {
                return;
            }

            if (!state.order) {
                state.order = generateOrder();
            }

            state.lastSimulation = null;

            if ($('result')) {
                $('result').hidden = true;
            }

            if ($('bridgeAmount')) {
                $('bridgeAmount').textContent = formatEUR(cartTotalCents());
            }

            showTpvBlocks();
            renderMerchantParamCards();

            await sleep(250);
            scrollToId('bridge');
        });

        $('paySaved')?.addEventListener('change', function () {
            const fields = $('newCardFields');

            if (fields) {
                fields.hidden = true;
            }

            updatePayButtonState();
        });

        $('payNew')?.addEventListener('change', function () {
            const fields = $('newCardFields');

            if (fields) {
                fields.hidden = false;
            }

            updatePayButtonState();
        });

        ['cardPan', 'cardExp', 'cardCvv'].forEach((id) => {
            $(id)?.addEventListener('input', updatePayButtonState);
        });

        $('btnCancelTpv')?.addEventListener('click', function () {
            hideSimulationBlocks();
            scrollToId('shop');
        });

        $('btnPayTpv')?.addEventListener('click', simulatePayment);

        $('btnModeOk')?.addEventListener('click', function () {
            setMode('ok');
        });

        $('btnModeKo')?.addEventListener('click', function () {
            setMode('ko');
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        state.order = generateOrder();

        hideSimulationBlocks();
        setMode('ok');
        bindEvents();
        renderAll();
    });
})();