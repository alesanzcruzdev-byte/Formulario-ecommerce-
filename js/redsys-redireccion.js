(function () {
    const MAX_FUTURE_DS = 10;

    const profileConfig = {
        card: {
            label: 'Tarjeta estándar',
            hint: 'Perfil: Tarjeta estándar. No se autocompleta ningún campo opcional.',
            changes: ['Limpia métodos de pago específicos', 'Limpia teléfono Bizum'],
            values: {
                Ds_Merchant_PayMethods: '',
                Ds_Merchant_Bizum_MobileNumber: ''
            }
        },
        bizum: {
            label: 'Bizum',
            hint: 'Perfil: Bizum. Se autocompleta Ds_Merchant_PayMethods = z.',
            changes: ['Ds_Merchant_PayMethods = z', 'Permite informar teléfono Bizum si aplica'],
            values: {
                Ds_Merchant_PayMethods: 'z'
            }
        },
        paygold: {
            label: 'Paygold',
            hint: 'Perfil: Paygold preparado. Ajustaremos los parámetros específicos cuando definamos la operativa.',
            changes: ['Perfil reservado para Paygold'],
            values: {}
        },
        transfer: {
            label: 'Transferencia',
            hint: 'Perfil: Transferencia preparado. Ajustaremos los parámetros específicos cuando definamos la operativa.',
            changes: ['Perfil reservado para transferencia'],
            values: {}
        },
        domiciliation: {
            label: 'Domiciliación',
            hint: 'Perfil: Domiciliación preparado. Ajustaremos los parámetros específicos cuando definamos la operativa.',
            changes: ['Perfil reservado para domiciliación'],
            values: {}
        }
    };

    const $ = (selector) => document.querySelector(selector);
    const $$ = (selector) => Array.from(document.querySelectorAll(selector));

    const operationProfile = $('#operation_profile');
    const operationHint = $('#operation_hint');
    const operationChanges = $('#operation_changes');
    const merchantPreview = $('#merchant_preview');
    const previewEntorno = $('#preview_entorno');
    const previewProfile = $('#preview_profile');
    const previewSignature = $('#preview_signature');
    const signatureHelp = $('#signatureHelp');
    const futureDsContainer = $('#futureDsContainer');

    let commerceTemplates = {};
    const plantillasContainer = $('#plantillasContainer');

    function getValue(selector) {
        const element = $(selector);
        return element ? element.value.trim() : '';
    }

    function setDsValue(dsName, value) {
        const element = document.querySelector(`[data-ds="${dsName}"]`);
        if (element) {
            element.value = value;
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

    function setOperationInfo(profileKey) {
        const profile = profileConfig[profileKey] || profileConfig.card;

        if (operationHint) {
            operationHint.textContent = profile.hint;
        }

        if (previewProfile) {
            previewProfile.textContent = profile.label;
        }

        if (operationChanges) {
            operationChanges.innerHTML = '';

            if (!profile.changes.length) {
                const li = document.createElement('li');
                li.textContent = 'Ninguno';
                operationChanges.appendChild(li);
                return;
            }

            profile.changes.forEach((change) => {
                const li = document.createElement('li');
                li.textContent = change;
                operationChanges.appendChild(li);
            });
        }
    }

    function applyProfile() {
        const profileKey = operationProfile ? operationProfile.value : 'card';
        const profile = profileConfig[profileKey] || profileConfig.card;

        Object.entries(profile.values).forEach(([dsName, value]) => {
            setDsValue(dsName, value);
        });

        setOperationInfo(profileKey);
        updatePreview();
    }

    function resetProfile() {
        setDsValue('Ds_Merchant_PayMethods', '');
        setDsValue('Ds_Merchant_Bizum_MobileNumber', '');

        if (operationProfile) {
            operationProfile.value = 'card';
        }

        setOperationInfo('card');
        updatePreview();
    }

    function addFutureDsRow() {
        if (!futureDsContainer) {
            return;
        }

        const currentRows = $$('.future-ds-row').length;

        if (currentRows >= MAX_FUTURE_DS) {
            alert('Solo se pueden añadir hasta 10 campos DS adicionales.');
            return;
        }

        const row = document.createElement('div');
        row.className = 'future-ds-row';

        row.innerHTML = `
            <div class="form-group">
                <label>Nombre DS</label>
                <input type="text" class="future-ds-name" placeholder="Ej. Ds_Merchant_NuevoParametro">
            </div>

            <div class="form-group">
                <label>Valor</label>
                <input type="text" class="future-ds-value" placeholder="Valor del parámetro">
            </div>

            <button type="button" class="btn-secondary btn-remove-ds" title="Eliminar">×</button>
        `;

        row.querySelector('.btn-remove-ds').addEventListener('click', function () {
            row.remove();
            updatePreview();
        });

        row.querySelectorAll('input').forEach((input) => {
            input.addEventListener('input', updatePreview);
        });

        futureDsContainer.appendChild(row);
    }

    function collectMerchantParameters() {
        const merchantParameters = {
            Ds_Merchant_MerchantCode: getValue('#ds_merchantCode'),
            Ds_Merchant_Terminal: getValue('#ds_terminal'),
            Ds_Merchant_TransactionType: getValue('#ds_transactionType'),
            Ds_Merchant_Order: getValue('#order'),
            Ds_Merchant_Amount: getValue('#amount'),
            Ds_Merchant_Currency: getValue('#ds_currency')
        };

        $$('[data-ds]').forEach((element) => {
            const key = element.dataset.ds;
            const value = element.value.trim();

            if (!key || value === '') {
                return;
            }

            merchantParameters[key] = value;
        });

        $$('.future-ds-row').forEach((row) => {
            const name = row.querySelector('.future-ds-name')?.value.trim();
            const value = row.querySelector('.future-ds-value')?.value.trim();

            if (!name || !value) {
                return;
            }

            merchantParameters[name] = value;
        });

        Object.keys(merchantParameters).forEach((key) => {
            if (merchantParameters[key] === '') {
                delete merchantParameters[key];
            }
        });

        return merchantParameters;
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
            if (signatureType === 'sha512') {
                signatureHelp.textContent = 'Se usará la librería signatureUtils512 para generar la firma SHA512.';
            } else {
                signatureHelp.textContent = 'Se usará la librería apiRedsys.php para generar la firma SHA256.';
            }
        }
    }

    function updatePreview() {
        const entorno = getSelectedRadioValue('entorno') || 'SIS-T';

        if (previewEntorno) {
            previewEntorno.textContent = entorno;
        }

        updateSignatureInfo();

        const profileKey = operationProfile ? operationProfile.value : 'card';
        const profile = profileConfig[profileKey] || profileConfig.card;

        if (previewProfile) {
            previewProfile.textContent = profile.label;
        }

        const params = collectMerchantParameters();

        if (merchantPreview) {
            merchantPreview.textContent = JSON.stringify(params, null, 2);
        }
    }

    function resetForm() {
        const inputs = $$('input[type="text"], input[type="password"], input[type="url"], textarea');
        inputs.forEach((input) => {
            input.value = '';
        });

        const amount = $('#amount');
        if (amount) {
            amount.value = '100';
        }

        const currency = $('#ds_currency');
        if (currency) {
            currency.value = '978';
        }

        const transactionType = $('#ds_transactionType');
        if (transactionType) {
            transactionType.value = '0';
        }

        const order = $('#order');
        if (order) {
            order.value = generateOrder();
        }

        if (futureDsContainer) {
            futureDsContainer.innerHTML = '';
        }

        resetProfile();
        updatePreview();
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

        const merchantCode = $('#ds_merchantCode');
        const terminal = $('#ds_terminal');
        const secret = $('#ds_secret');

        if (merchantCode) {
            merchantCode.value = template.merchant_code || '';
        }

        if (terminal) {
            terminal.value = template.terminal || '';
        }

        if (secret) {
            secret.value = template.secret_key || '';
        }

        if (template.entorno) {
            const entornoRadio = document.querySelector(`input[name="entorno"][value="${template.entorno}"]`);

            if (entornoRadio) {
                entornoRadio.checked = true;
            }
        }

        updatePreview();
    }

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

    function init() {
        const order = $('#order');


        if (order && !order.value) {
            order.value = generateOrder();
        }

        loadCommerceTemplates();

        $('#btnRenewOrder')?.addEventListener('click', function () {
            $('#order').value = generateOrder();
            updatePreview();
        });

        $('#apply_profile')?.addEventListener('click', applyProfile);
        $('#reset_profile')?.addEventListener('click', resetProfile);
        $('#btnAddFutureDs')?.addEventListener('click', addFutureDsRow);

        $('#btnResetFormulario')?.addEventListener('click', resetForm);

        $('#btnPrepareRecurringToken')?.addEventListener('click', function () {
            setDsValue('Ds_Merchant_Identifier', 'REQUIRED');
            setDsValue('Ds_Merchant_COF_INI', 'S');
            setDsValue('Ds_Merchant_COF_TYPE', 'R');
            updatePreview();
        });

        $('#btnPrepararOperacion')?.addEventListener('click', function () {
            updatePreview();

            const params = collectMerchantParameters();
            const secret = getValue('#ds_secret');
            const signatureType = getSignatureType();
            const entorno = getSelectedRadioValue('entorno') || 'SIS-T';

            const errores = [];

            const requiredFields = [
                'Ds_Merchant_MerchantCode',
                'Ds_Merchant_Terminal',
                'Ds_Merchant_TransactionType',
                'Ds_Merchant_Order',
                'Ds_Merchant_Amount',
                'Ds_Merchant_Currency'
            ];

            requiredFields.forEach((field) => {
                if (!params[field]) {
                    errores.push(`Falta el campo obligatorio ${field}`);
                }
            });

            if (!secret) {
                errores.push('Falta la contraseña de comercio.');
            }

            if (errores.length > 0) {
                alert(errores.join('\n'));
                return;
            }

            const merchantJsonInput = document.getElementById('merchant_json');
            const secretInput = document.getElementById('ds_secret_post');
            const signatureTypeInput = document.getElementById('signature_type_post');
            const entornoInput = document.getElementById('entorno_post');
            const submitForm = document.getElementById('redsysSubmitForm');

            if (!merchantJsonInput || !secretInput || !signatureTypeInput || !entornoInput || !submitForm) {
                alert('No se encontró el formulario interno de envío.');
                return;
            }

            merchantJsonInput.value = JSON.stringify(params);
            secretInput.value = secret;
            signatureTypeInput.value = signatureType;
            entornoInput.value = entorno;

            submitForm.submit();
        });

        operationProfile?.addEventListener('change', function () {
            setOperationInfo(this.value);
            updatePreview();
        });

        $$('input, select, textarea').forEach((element) => {
            element.addEventListener('input', updatePreview);
            element.addEventListener('change', updatePreview);
        });

        setOperationInfo(operationProfile ? operationProfile.value : 'card');
        updatePreview();
    }

    document.addEventListener('DOMContentLoaded', init);
})();