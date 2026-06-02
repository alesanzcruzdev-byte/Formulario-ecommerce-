(function () {
    const $ = (selector) => document.querySelector(selector);
    const $$ = (selector) => Array.from(document.querySelectorAll(selector));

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

    function getSelectedRadioValue(name) {
        return document.querySelector(`input[name="${name}"]:checked`)?.value || '';
    }

    function getValue(selector) {
        return $(selector)?.value?.trim() || '';
    }

    function setValue(selector, value) {
        const el = $(selector);

        if (el) {
            el.value = value ?? '';
        }
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    async function loadCommerceTemplates() {
        const container = $('#plantillasContainer');

        if (!container) {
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
            container.innerHTML = '';

            if (!json.plantillas || json.plantillas.length === 0) {
                container.innerHTML = '<p class="field-hint">No hay plantillas activas configuradas.</p>';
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

                container.appendChild(label);
            });

            const selected = document.querySelector('input[name="plantilla"]:checked');

            if (selected) {
                applyTemplate(selected.value);
            }

            $$('input[name="plantilla"]').forEach((radio) => {
                radio.addEventListener('change', function () {
                    applyTemplate(this.value);
                });
            });
        } catch (error) {
            container.innerHTML = '<p class="field-hint">Error cargando plantillas de comercio.</p>';
        }
    }

    function applyTemplate(code) {
        const template = commerceTemplates[code];

        if (!template) {
            return;
        }

        setValue('#merchant_code', template.merchant_code || '');
        setValue('#terminal', template.terminal || '');
        setValue('#secret_key', template.secret_key || '');

        if (template.entorno) {
            const entornoRadio = document.querySelector(`input[name="entorno"][value="${template.entorno}"]`);

            if (entornoRadio) {
                entornoRadio.checked = true;
            }
        }

        updatePreview();
    }

    function buildPreviewPayload() {
        const mode = getValue('#modo_ejecucion') || 'programado';

        return {
            Ds_Merchant_MerchantCode: getValue('#merchant_code'),
            Ds_Merchant_Terminal: getValue('#terminal'),
            Ds_Merchant_TransactionType: '0',
            Ds_Merchant_Order: getValue('#order_id'),
            Ds_Merchant_Amount: getValue('#amount'),
            Ds_Merchant_Currency: getValue('#currency'),
            Ds_Merchant_Identifier: 'REQUIRED',
            Ds_Merchant_COF_INI: 'S',
            Ds_Merchant_COF_TYPE: 'R',
            Ds_Merchant_ProductDescription: getValue('#descripcion') || getValue('#nombre_programado'),
            Necom_Modo_Ejecucion: mode
        };
    }

    function updatePreview() {
        const entorno = getSelectedRadioValue('entorno') || 'SIS-T';

        if ($('#preview_entorno')) {
            $('#preview_entorno').textContent = entorno;
        }

        if ($('#jsonPreview')) {
            $('#jsonPreview').textContent = JSON.stringify(buildPreviewPayload(), null, 2);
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

    function updateExecutionModeUI() {
        const mode = getValue('#modo_ejecucion') || 'programado';
        const isManual = mode === 'manual';

        $$('.recurring-programmed-field').forEach((element) => {
            element.hidden = isManual;
        });

        $$('.recurring-manual-field').forEach((element) => {
            element.hidden = !isManual;
        });

        const periodicidad = $('#periodicidad');
        const numeroPagos = $('#numero_pagos');
        const fechaInicio = $('#fecha_inicio');

        if (periodicidad) {
            periodicidad.required = !isManual;
        }

        if (numeroPagos) {
            numeroPagos.required = !isManual;
        }

        if (fechaInicio) {
            fechaInicio.required = !isManual;
        }

        updatePreview();
    }

    function bindEvents() {
        $('#btnGenerateOrder')?.addEventListener('click', function () {
            setValue('#order_id', generateOrder());
            updatePreview();
        });

        $('#modo_ejecucion')?.addEventListener('change', updateExecutionModeUI);

        $$('input, select, textarea').forEach((field) => {
            field.addEventListener('input', updatePreview);
            field.addEventListener('change', updatePreview);
        });

    }

    function setDefaultDate() {
        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0');
        const dd = String(today.getDate()).padStart(2, '0');

        setValue('#fecha_inicio', `${yyyy}-${mm}-${dd}`);
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindPasswordToggles();
        bindEvents();
        setDefaultDate();

        if (!getValue('#order_id')) {
            setValue('#order_id', generateOrder());
        }

        loadCommerceTemplates();
        updateExecutionModeUI();
        updatePreview();
    });
})();