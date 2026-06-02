(function () {
    const $ = (selector) => document.querySelector(selector);
    const $$ = (selector) => Array.from(document.querySelectorAll(selector));

    const STEP_HINTS = {
        init: 'Paso 1 seleccionado: prepara la petición inicial para obtener la información necesaria del flujo EMV3DS.',
        method: 'Paso 2 seleccionado: ejecuta el 3DSMethod con la URL y el threeDSServerTransID recibidos en el paso 1.',
        auth: 'Paso 3 seleccionado: construye la petición de autorización con los datos de autenticación 3DSv2.',
        challenge: 'Paso 4 seleccionado: procesa la autenticación challenge cuando el emisor la requiera.',
        confirm: 'Paso 5 seleccionado: confirma el resultado final de la autorización.'
    };

    const STEP_LABELS = {
        init: 'Inicio',
        method: '3DSMethod',
        auth: 'Autorización',
        challenge: 'Challenge',
        confirm: 'Confirmación'
    };

    let commerceTemplates = {};

    const restStep = $('#restStep');
    const restStepHint = $('#restStepHint');
    const restJsonPreview = $('#restJsonPreview');
    const restResponsePreview = $('#restResponsePreview');
    const previewEntorno = $('#preview_entorno');
    const previewStep = $('#preview_step');
    const previewTemplate = $('#preview_template');
    const plantillasContainer = $('#plantillasContainer');

    function getBasePath() {
        const path = window.location.pathname;
        const marker = '/formularios/';

        const pos = path.indexOf(marker);

        if (pos === -1) {
            return '/ecomPruebas/';
        }

        return path.substring(0, pos + 1);
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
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

    function addIfValue(object, key, value) {
        if (value !== undefined && value !== null && String(value).trim() !== '') {
            object[key] = String(value).trim();
        }
    }

    function getSelectedRadioValue(name) {
        return document.querySelector(`input[name="${name}"]:checked`)?.value || '';
    }

    function getSignatureType() {
        return document.querySelector('input[name="rest_signature_type"]:checked')?.value || 'sha512';
    }

    function getCurrentStep() {
        return restStep?.value || 'init';
    }

    function toBase64Unicode(value) {
        return btoa(unescape(encodeURIComponent(value)));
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

            $$('input[name="plantilla"]').forEach((radio) => {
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

        setValue('#rest_merchantCode', template.merchant_code || '');
        setValue('#rest_terminal', template.terminal || '');
        setValue('#rest_secretKey', template.secret_key || '');
        setValue('#rest_currency', '978');

        if (template.entorno) {
            const entornoRadio = document.querySelector(`input[name="entorno"][value="${template.entorno}"]`);

            if (entornoRadio) {
                entornoRadio.checked = true;
            }
        }

        if (previewTemplate) {
            previewTemplate.textContent = template.nombre || templateCode;
        }

        updatePreview();
    }

    function generateOrder() {
        const now = new Date();

        const year = String(now.getFullYear()).slice(-2);
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');

        return `${year}${month}${day}${hours}${minutes}${seconds}`;
    }

    function buildInitPayload() {
        const payload = {};

        addIfValue(payload, 'Ds_Merchant_MerchantCode', getValue('#rest_merchantCode'));
        addIfValue(payload, 'Ds_Merchant_Terminal', getValue('#rest_terminal'));
        addIfValue(payload, 'Ds_Merchant_TransactionType', getValue('#rest_transactionType'));
        addIfValue(payload, 'Ds_Merchant_Order', getValue('#rest_order'));
        addIfValue(payload, 'Ds_Merchant_Amount', getValue('#rest_amount'));
        addIfValue(payload, 'Ds_Merchant_Currency', getValue('#rest_currency'));
        addIfValue(payload, 'Ds_Merchant_Pan', getValue('#rest_pan'));
        addIfValue(payload, 'Ds_Merchant_ExpiryDate', getValue('#rest_expiryDate'));
        addIfValue(payload, 'Ds_Merchant_CVV2', getValue('#rest_cvv2'));
        addIfValue(payload, 'Ds_Merchant_idOper', getValue('#rest_idOper'));
        addIfValue(payload, 'Ds_Merchant_Excep_SCA', getValue('#rest_excepSca'));

        const requestReference = $('#rest_requestReference')?.checked;
        const identifier = getValue('#rest_identifier');

        if (requestReference) {
            payload.Ds_Merchant_Identifier = 'REQUIRED';
        } else {
            addIfValue(payload, 'Ds_Merchant_Identifier', identifier);
        }

        const threeDSInfo = getValue('#rest_threeDSInfo');

        if (threeDSInfo) {
            payload.DS_EMV3DS = {
                threeDSInfo
            };
        }

        return payload;
    }

    function buildAuthorizationPayload() {
        const payload = {
            Ds_Merchant_MerchantCode: getValue('#rest_merchantCode'),
            Ds_Merchant_Terminal: getValue('#rest_terminal'),
            Ds_Merchant_TransactionType: getValue('#rest_transactionType'),
            Ds_Merchant_Order: getValue('#rest_order'),
            Ds_Merchant_Amount: getValue('#rest_amount'),
            Ds_Merchant_Currency: getValue('#rest_currency')
        };

        const idOper = getValue('#rest_idOper');
        const pan = getValue('#rest_pan');
        const expiry = getValue('#rest_expiryDate');
        const cvv = getValue('#rest_cvv2');

        if (idOper) {
            payload.Ds_Merchant_idOper = idOper;
        } else {
            payload.Ds_Merchant_Pan = pan;
            payload.Ds_Merchant_ExpiryDate = expiry;
            payload.Ds_Merchant_CVV2 = cvv;
        }

        const identifier = getValue('#rest_identifier');
        if (identifier) {
            payload.Ds_Merchant_Identifier = identifier;
        }

        payload.Ds_Merchant_EMV3DS = {
            threeDSInfo: 'AuthenticationData',
            protocolVersion: getValue('#threeDS_protocolVersion') || '2.2.0',
            browserJavascriptEnabled: 'true',
            browserAcceptHeader: 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8,application/json',
            browserUserAgent: navigator.userAgent,
            threeDSServerTransID: getValue('#threeDS_serverTransID'),
            browserJavaEnabled: 'false',
            browserLanguage: navigator.language || 'ES-es',
            browserColorDepth: String(screen.colorDepth || 24),
            browserScreenHeight: String(screen.height || 1080),
            browserScreenWidth: String(screen.width || 1920),
            browserTZ: String(new Date().getTimezoneOffset()),
            threeDSCompInd: getValue('#threeDS_compInd') || 'N',
            notificationURL: `${getBasePath()}resultado/notificacion_redsys.php`
        };

        Object.keys(payload.Ds_Merchant_EMV3DS).forEach((key) => {
            if (
                payload.Ds_Merchant_EMV3DS[key] === '' ||
                payload.Ds_Merchant_EMV3DS[key] === null ||
                payload.Ds_Merchant_EMV3DS[key] === undefined
            ) {
                delete payload.Ds_Merchant_EMV3DS[key];
            }
        });

        Object.keys(payload).forEach((key) => {
            if (
                payload[key] === '' ||
                payload[key] === null ||
                payload[key] === undefined
            ) {
                delete payload[key];
            }
        });

        return payload;
    }

    function buildMethodPayload() {
        const payload = {
            threeDSMethodURL: getValue('#rest_threeDSMethodURL'),
            threeDSMethodData: {
                threeDSMethodNotificationURL: getValue('#rest_threeDSMethodNotificationURL'),
                threeDSServerTransID: getValue('#rest_threeDSServerTransID')
            }
        };

        const sendExtra = $('#rest_method_sendExtra')?.checked;
        const extraKey = getValue('#rest_method_extraKey');
        const extraValue = getValue('#rest_method_extraValue');

        if (sendExtra && extraKey) {
            payload.threeDSMethodData[extraKey] = extraValue;
        }

        return payload;
    }

    function buildCurrentPayload() {
        const step = getCurrentStep();

        if (step === 'method') {
            return buildMethodPayload();
        }

        if (step === 'auth' || step === 'authorization' || step === '3') {
            return buildAuthorizationPayload();
        }

        if (step === 'challenge') {
            return {
                pendiente: 'Bloque de challenge pendiente de adaptar',
                origen: 'rest-form.html'
            };
        }

        if (step === 'confirm') {
            return {
                pendiente: 'Bloque de confirmación pendiente de adaptar',
                origen: 'rest-form.html'
            };
        }

        return buildInitPayload();
    }

    function updateVisibleStep() {
        const currentStep = getCurrentStep();

        ['init', 'method', 'auth', 'challenge', 'confirm'].forEach((step) => {
            const section = $(`#rest-step-${step}`);

            if (!section) {
                return;
            }

            if (step === 'init') {
                section.hidden = false;
                return;
            }

            section.hidden = step !== currentStep;
        });

        if (restStepHint) {
            restStepHint.textContent = STEP_HINTS[currentStep] || '';
        }

        if (previewStep) {
            previewStep.textContent = STEP_LABELS[currentStep] || currentStep;
        }

        updatePreview();
    }

    function updatePreview() {
        const entorno = getSelectedRadioValue('entorno') || 'SIS-T';

        if (previewEntorno) {
            previewEntorno.textContent = entorno;
        }

        const payload = buildCurrentPayload();

        if (restJsonPreview) {
            restJsonPreview.textContent = JSON.stringify(payload, null, 2);
        }
    }

    function resetCurrentStep() {
        const currentStep = getCurrentStep();
        const section = $(`#rest-step-${currentStep}`);

        if (!section) {
            return;
        }

        section.querySelectorAll('input, select, textarea').forEach((field) => {
            const type = (field.type || '').toLowerCase();

            if (type === 'button' || type === 'submit' || type === 'reset') {
                return;
            }

            if (type === 'radio' || type === 'checkbox') {
                field.checked = false;
                return;
            }

            if (field.tagName.toLowerCase() === 'select') {
                field.selectedIndex = 0;
                return;
            }

            field.value = '';
        });

        if (currentStep === 'method') {
            setValue('#rest_threeDSMethodURL', 'https://sis-d.redsys.es/sis-simulador-web/threeDsMethod.jsp');
            setValue('#rest_threeDSMethodNotificationURL', 'https://tu-dominio.com/notificacion-3ds-method');
        }

        updatePreview();
    }

    function buildThreeDSMethodData() {
        const payload = buildMethodPayload().threeDSMethodData;
        const json = JSON.stringify(payload, null, 2);
        const base64 = toBase64Unicode(JSON.stringify(payload));

        setValue('#rest_threeDSMethodDataPreview', `JSON:\n${json}\n\nBase64:\n${base64}`);
        updatePreview();
    }

    function applyInitResponseTo3DSFields(decoded) {
        const emv = decoded?.Ds_EMV3DS || decoded?.DS_EMV3DS || {};

        if (!emv || typeof emv !== 'object') {
            return;
        }

        if (emv.protocolVersion && $('#threeDS_protocolVersion')) {
            $('#threeDS_protocolVersion').value = emv.protocolVersion;
        }

        if (emv.threeDSServerTransID && $('#threeDS_serverTransID')) {
            $('#threeDS_serverTransID').value = emv.threeDSServerTransID;
        }

        updatePreview();
    }

    function bindPasswordToggles() {
        $$('.password-toggle-btn').forEach((button) => {
            button.addEventListener('click', function () {
                const wrap = button.closest('.password-input-wrap');

                if (!wrap) {
                    return;
                }

                const input = wrap.querySelector('input');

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

    function bindToggleSwitches() {
        $$('.toggle-switch').forEach((toggle) => {
            const input = toggle.querySelector('input');
            const text = toggle.querySelector('strong');

            if (!input || !text) {
                return;
            }

            input.addEventListener('change', function () {
                text.textContent = input.checked ? 'Sí' : 'No';
            });
        });
    }

    async function sendRestRequest() {
        updatePreview();

        const step = getCurrentStep();
        const entorno = getSelectedRadioValue('entorno') || 'SIS-T';
        const payload = buildCurrentPayload();
        const secretKey = getValue('#rest_secretKey');
        const signatureType = getSignatureType();

        if (!['init', 'auth'].includes(step)) {
            alert('De momento el envío real está habilitado para el Paso 1 · Iniciar petición y Paso 3 · Autorización.');
            return;
        }

        if (!secretKey) {
            alert('Falta la contraseña de comercio.');
            return;
        }

        const requiredFields = [
            'Ds_Merchant_MerchantCode',
            'Ds_Merchant_Terminal',
            'Ds_Merchant_TransactionType',
            'Ds_Merchant_Order',
            'Ds_Merchant_Amount',
            'Ds_Merchant_Currency'
        ];

        const errores = [];

        requiredFields.forEach((field) => {
            if (!payload[field]) {
                errores.push(`Falta ${field}`);
            }
        });

        if (step === 'init') {
            if (!payload.DS_EMV3DS || !payload.DS_EMV3DS.threeDSInfo) {
                errores.push('Falta DS_EMV3DS.threeDSInfo');
            }
        }

        if (step === 'auth') {
            const hasCard = payload.Ds_Merchant_Pan && payload.Ds_Merchant_ExpiryDate && payload.Ds_Merchant_CVV2;
            const hasIdOper = Boolean(payload.Ds_Merchant_idOper);

            if (!hasCard && !hasIdOper) {
                errores.push('Para autorización REST debes informar PAN + caducidad + CVV2 o idOper.');
            }

            if (!payload.Ds_Merchant_EMV3DS || !payload.Ds_Merchant_EMV3DS.threeDSInfo) {
                errores.push('Falta Ds_Merchant_EMV3DS.threeDSInfo.');
            }
        }

        if (errores.length > 0) {
            alert(errores.join('\n'));
            return;
        }

        if (restResponsePreview) {
            restResponsePreview.textContent = JSON.stringify({
                estado: 'Enviando petición REST a Redsys...'
            }, null, 2);
        }

        const endpoint = step === 'auth'
            ? 'api/enviar_rest_autorizacion.php'
            : 'api/enviar_rest_redsys.php';

        const body = step === 'auth'
            ? {
                entorno,
                signature_type: signatureType,
                secret_key: secretKey,
                merchant_params: payload
            }
            : {
                step,
                entorno,
                payload,
                secretKey,
                signatureType
            };

        try {
            const response = await fetch(`${getBasePath()}${endpoint}`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(body)
            });

            const json = await response.json();

            if (restResponsePreview) {
                restResponsePreview.textContent = JSON.stringify(json, null, 2);
            }

            if (!json.ok) {
                alert(json.error || 'No se pudo enviar la operación REST.');
                return;
            }

            if (step === 'init') {
                applyInitResponseTo3DSFields(json.decoded || json.response?.json || json.response || {});
            }

            alert('Petición REST enviada y guardada en histórico.');
        } catch (error) {
            if (restResponsePreview) {
                restResponsePreview.textContent = JSON.stringify({
                    ok: false,
                    error: error?.message || String(error)
                }, null, 2);
            }

            alert('No se pudo contactar con el backend REST.');
        }
    }

    function bindEvents() {
        restStep?.addEventListener('change', updateVisibleStep);

        $('#btnGenerateRestOrder')?.addEventListener('click', function () {
            setValue('#rest_order', generateOrder());
            updatePreview();
        });

        $('#btnResetRest')?.addEventListener('click', resetCurrentStep);


        $('#btnBuildThreeDSMethodData')?.addEventListener('click', buildThreeDSMethodData);

        $('#btnSubmit3DSMethod')?.addEventListener('click', function () {
            buildThreeDSMethodData();
            alert('De momento dejamos preparado el payload. En el siguiente paso ejecutaremos el 3DSMethod real.');
        });

        $('#btnEnviarRest')?.addEventListener('click', sendRestRequest);

        $$('input, select, textarea').forEach((field) => {
            field.addEventListener('input', updatePreview);
            field.addEventListener('change', updatePreview);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindPasswordToggles();
        bindToggleSwitches();
        bindEvents();

        if (!getValue('#rest_order')) {
            setValue('#rest_order', generateOrder());
        }

        loadCommerceTemplates();
        updateVisibleStep();
    });
})();