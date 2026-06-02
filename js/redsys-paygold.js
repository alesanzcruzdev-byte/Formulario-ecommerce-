(function () {
    const $ = (selector) => document.querySelector(selector);
    const $$ = (selector) => Array.from(document.querySelectorAll(selector));

    const merchantPreview = $('#merchant_preview');
    const previewEntorno = $('#preview_entorno');
    const previewSignature = $('#preview_signature');
    const signatureHelp = $('#signatureHelp');
    const plantillasContainer = $('#plantillasContainer');

    let commerceTemplates = {};

    function getBasePath() {
        const path = window.location.pathname;
        const marker = '/formularios/';

        const pos = path.indexOf(marker);

        if (pos === -1) {
            return '/ecomPruebas/';
        }

        return path.substring(0, pos + 1);
    }

    function getValue(selector) {
        const element = $(selector);
        return element ? element.value.trim() : '';
    }

    function setValue(selector, value) {
        const element = $(selector);

        if (element) {
            element.value = value ?? '';
        }
    }

    function getSelectedRadioValue(name) {
        const selected = document.querySelector(`input[name="${name}"]:checked`);
        return selected ? selected.value : '';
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

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function getSignatureType() {
        return getSelectedRadioValue('signature_type') || 'sha256';
    }

    function getSignatureLabel(signatureType) {
        return signatureType === 'sha512' ? 'SHA512' : 'SHA256';
    }

    function updateSignatureInfo() {
        const signatureType = getSignatureType();
        const label = getSignatureLabel(signatureType);

        if (previewSignature) {
            previewSignature.textContent = label;
        }

        if (signatureHelp) {
            signatureHelp.textContent = signatureType === 'sha512'
                ? 'Se usará la librería signatureUtils512 para generar la firma SHA512.'
                : 'Se usará la librería apiRedsys.php para generar la firma SHA256.';
        }
    }

    function buildXmlData() {
        const buyerName = getValue('#buyer_name');
        const buyerAddress = getValue('#buyer_address');
        const freeText = getValue('#free_text');
        const mailSubject = getValue('#mail_subject');

        if (!buyerName && !buyerAddress && !freeText && !mailSubject) {
            return '';
        }

        return [
            buyerName ? `<nombreComprador>${buyerName}</nombreComprador>` : '',
            buyerAddress ? `<direccionComprador>${buyerAddress}</direccionComprador>` : '',
            freeText ? `<textoLibre1>${freeText}</textoLibre1>` : '',
            mailSubject ? `<subjectMailCliente>${mailSubject}</subjectMailCliente>` : ''
        ].filter(Boolean).join('');
    }

    function addIfValue(object, key, value) {
        if (value !== null && value !== undefined && String(value).trim() !== '') {
            object[key] = String(value).trim();
        }
    }

    function formatPaygoldExpiryDate(datetimeValue) {
        if (!datetimeValue) {
            return '';
        }

        const date = new Date(datetimeValue);

        if (Number.isNaN(date.getTime())) {
            return '';
        }

        const yyyy = date.getFullYear();
        const mm = String(date.getMonth() + 1).padStart(2, '0');
        const dd = String(date.getDate()).padStart(2, '0');
        const hh = String(date.getHours()).padStart(2, '0');
        const mi = String(date.getMinutes()).padStart(2, '0');
        const ss = '00';
        const ms = '000';

        return `${yyyy}-${mm}-${dd}-${hh}.${mi}.${ss}.${ms}`;
    }

    function collectMerchantParameters() {
        const params = {
            Ds_Merchant_MerchantCode: getValue('#ds_merchantCode'),
            Ds_Merchant_Terminal: getValue('#ds_terminal'),
            Ds_Merchant_TransactionType: 'F',
            Ds_Merchant_Order: getValue('#order'),
            Ds_Merchant_Amount: getValue('#amount'),
            Ds_Merchant_Currency: getValue('#ds_currency')
        };

        addIfValue(params, 'Ds_Merchant_MerchantURL', getValue('#merchant_url'));
        addIfValue(params, 'Ds_Merchant_Customer_Mail', getValue('#customer_mail'));
        addIfValue(params, 'Ds_Merchant_Customer_Mobile', getValue('#customer_mobile'));
        const expiryDate = formatPaygoldExpiryDate(getValue('#expiry_date_picker'));
        setValue('#expiry_date', expiryDate);
        addIfValue(params, 'Ds_Merchant_P2F_ExpiryDate', expiryDate);
        addIfValue(params, 'Ds_Merchant_Customer_Sms_Text', getValue('#sms_text'));
        addIfValue(params, 'Ds_Merchant_Identifier', getValue('#identifier'));

        const xmlData = buildXmlData();

        if (xmlData) {
            params.Ds_Merchant_P2F_XMLData = xmlData;
        }

        Object.keys(params).forEach((key) => {
            if (params[key] === '') {
                delete params[key];
            }
        });

        return params;
    }

    function updatePreview() {
        const entorno = getSelectedRadioValue('entorno') || 'SIS-T';

        if (previewEntorno) {
            previewEntorno.textContent = entorno;
        }

        updateSignatureInfo();

        if (merchantPreview) {
            merchantPreview.textContent = JSON.stringify(collectMerchantParameters(), null, 2);
        }
    }

    async function loadCommerceTemplates() {
        if (!plantillasContainer) {
            return;
        }

        try {
            const response = await fetch(`${getBasePath()}api/plantillas_comercio.php`, {
                credentials: 'same-origin'
            });

            const json = await response.json();

            if (!json.ok) {
                throw new Error('No se pudieron cargar las plantillas.');
            }

            commerceTemplates = {};
            plantillasContainer.innerHTML = '';

            if (!json.plantillas || json.plantillas.length === 0) {
                plantillasContainer.innerHTML = '<p class="field-hint">No hay plantillas activas configuradas.</p>';
                return;
            }

            json.plantillas.forEach((template, index) => {
                commerceTemplates[template.codigo] = template;

                const label = document.createElement('label');
                label.className = 'radio-line';

                label.innerHTML = `
                    <input type="radio" name="plantilla" value="${escapeHtml(template.codigo)}" ${index === 0 ? 'checked' : ''}>
                    <span>${escapeHtml(template.nombre)}</span>
                `;

                plantillasContainer.appendChild(label);
            });

            const selected = document.querySelector('input[name="plantilla"]:checked');

            if (selected) {
                applyCommerceTemplate(selected.value);
            }

            document.querySelectorAll('input[name="plantilla"]').forEach((radio) => {
                radio.addEventListener('change', function () {
                    applyCommerceTemplate(this.value);
                });
            });
        } catch (error) {
            plantillasContainer.innerHTML = '<p class="field-hint">Error cargando plantillas de comercio.</p>';
        }
    }

    function applyCommerceTemplate(templateCode) {
        const template = commerceTemplates[templateCode];

        if (!template) {
            return;
        }

        setValue('#ds_merchantCode', template.merchant_code || '');
        setValue('#ds_terminal', template.terminal || '');
        setValue('#ds_secret', template.secret_key || '');

        if (template.entorno) {
            const entornoRadio = document.querySelector(`input[name="entorno"][value="${template.entorno}"]`);

            if (entornoRadio) {
                entornoRadio.checked = true;
            }
        }

        updatePreview();
    }

    function resetForm() {
        setValue('#amount', '100');
        setValue('#ds_currency', '978');
        setValue('#order', generateOrder());
        setValue('#customer_mail', '');
        setValue('#customer_mobile', '');
        setValue('#expiry_date', '');
        setValue('#expiry_date_picker', '');
        setValue('#identifier', '');
        setValue('#sms_text', '');
        setValue('#buyer_name', '');
        setValue('#buyer_address', '');
        setValue('#mail_subject', '');
        setValue('#free_text', '');

        $('#paygoldResponseBox').hidden = true;

        updatePreview();
    }

    function showResponse(json) {
        const box = $('#paygoldResponseBox');

        if (!box) {
            return;
        }

        box.hidden = false;

        const data = json.response_data || {};
        const url = data.Ds_UrlPago2Fases || data.DS_URLPAGO2FASES || '';

        $('#responseStatus').textContent = json.status || '—';
        $('#responseCode').textContent = json.result_code || data.Ds_Response || '—';
        $('#responseOrder').textContent = data.Ds_Order || data.DS_ORDER || getValue('#order') || '—';
        $('#responsePaygoldUrl').value = url || '';

        const badge = $('#paygoldStatusBadge');

        if (badge) {
            badge.textContent = url ? 'LINK GENERADO' : (json.status || 'RESPUESTA');
            badge.className = url ? 'badge badge-active' : 'badge badge-warning';
        }

        const openLink = $('#responseOpenUrl');

        if (openLink) {
            if (url) {
                openLink.href = url;
                openLink.hidden = false;
            } else {
                openLink.hidden = true;
            }
        }

        box.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    async function sendPaygold() {
        updatePreview();

        const params = collectMerchantParameters();
        const secret = getValue('#ds_secret');
        const signatureType = getSignatureType();
        const entorno = getSelectedRadioValue('entorno') || 'SIS-T';

        const errores = [];

        [
            'Ds_Merchant_MerchantCode',
            'Ds_Merchant_Terminal',
            'Ds_Merchant_TransactionType',
            'Ds_Merchant_Order',
            'Ds_Merchant_Amount',
            'Ds_Merchant_Currency'
        ].forEach((field) => {
            if (!params[field]) {
                errores.push(`Falta el campo obligatorio ${field}`);
            }
        });

        if (!secret) {
            errores.push('Falta la contraseña de comercio.');
        }

        if (!params.Ds_Merchant_Customer_Mail && !params.Ds_Merchant_Customer_Mobile) {
            const continuar = confirm(
                'No has informado email ni móvil. Redsys generará el enlace, pero no lo enviará automáticamente. ¿Continuar?'
            );

            if (!continuar) {
                return;
            }
        }

        if (params.Ds_Merchant_Customer_Sms_Text && !params.Ds_Merchant_Customer_Sms_Text.includes('@URL@')) {
            errores.push('El texto SMS personalizado debe incluir @URL@.');
        }

        if (errores.length > 0) {
            alert(errores.join('\n'));
            return;
        }

        try {
            const response = await fetch(`${getBasePath()}api/enviar_paygold_redsys.php`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    entorno,
                    signature_type: signatureType,
                    secret_key: secret,
                    merchant_params: params
                })
            });

            const json = await response.json();

            if (!json.ok) {
                alert(json.error || 'No se pudo enviar la operación PayGold.');
                return;
            }

            showResponse(json);
        } catch (error) {
            alert('No se pudo contactar con el backend PayGold.');
        }
    }

    function bindPasswordToggles() {
        $$('.password-toggle-btn').forEach((button) => {
            button.addEventListener('click', function () {
                const wrap = button.closest('.password-input-wrap');
                const input = wrap?.querySelector('input');

                if (!input) {
                    return;
                }

                const isPassword = input.type === 'password';

                input.type = isPassword ? 'text' : 'password';
                button.textContent = isPassword ? '🙈' : '👁';
                button.title = isPassword ? 'Ocultar contraseña' : 'Ver contraseña';
            });
        });
    }

    function init() {
        if (!getValue('#order')) {
            setValue('#order', generateOrder());
        }

        bindPasswordToggles();
        loadCommerceTemplates();

        $('#btnRenewOrder')?.addEventListener('click', function () {
            setValue('#order', generateOrder());
            updatePreview();
        });

        $('#btnEnviarPaygold')?.addEventListener('click', sendPaygold);
        $('#btnResetPaygold')?.addEventListener('click', resetForm);

        $('#btnCopyPaygoldUrl')?.addEventListener('click', async function () {
            const value = getValue('#responsePaygoldUrl');

            if (!value) {
                alert('No hay URL PayGold para copiar.');
                return;
            }

            await navigator.clipboard.writeText(value);
            alert('URL copiada.');
        });

        $$('input, select, textarea').forEach((element) => {
            element.addEventListener('input', updatePreview);
            element.addEventListener('change', updatePreview);
        });

        updatePreview();
    }

    document.addEventListener('DOMContentLoaded', init);
})();