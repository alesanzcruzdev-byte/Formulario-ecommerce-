(function () {
    const $ = (selector) => document.querySelector(selector);
    const $$ = (selector) => Array.from(document.querySelectorAll(selector));

    const plantillasContainer = $('#plantillasContainer');
    const rtpCheckResult = $('#rtpCheckResult');
    const rtpStatus = $('#rtpStatus');
    const bizumResponseBox = $('#bizumResponseBox');
    const bizumResponse = $('#bizumResponse');
    const signatureHelp = $('#signatureHelp');
    const merchantPreview = $('#merchant_preview');
    const previewEntorno = $('#preview_entorno');
    const previewSignature = $('#preview_signature');
    const previewFlujo = $('#preview_flujo');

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

    function getFlowLabel(flow) {
        return flow === 'redireccion' ? 'Redireccion' : 'REST';
    }

    function addIfValue(target, key, value) {
        if (value !== '') {
            target[key] = value;
        }
    }

    function collectMerchantParameters() {
        const flow = getSelectedRadioValue('flujo_bizum') || 'rest';
        const merchantParameters = {
            Ds_Merchant_MerchantCode: getValue('#ds_merchantCode'),
            Ds_Merchant_Terminal: getValue('#ds_terminal'),
            Ds_Merchant_Order: getValue('#order'),
            Ds_Merchant_Amount: getValue('#amount'),
            Ds_Merchant_Currency: getValue('#ds_currency'),
            Ds_Merchant_TransactionType: getValue('#transaction_type'),
            Ds_Merchant_Bizum_MobileNumber: getValue('#bizum_mobile'),
            Ds_Merchant_PayMethods: 'z',
            Ds_Merchant_MerchantURL: getValue('#merchant_url')
        };

        if (flow === 'redireccion') {
            addIfValue(merchantParameters, 'Ds_Merchant_ConsumerLanguage', getValue('#consumer_language'));
            addIfValue(merchantParameters, 'Ds_Merchant_UrlOk', getValue('#url_ok'));
            addIfValue(merchantParameters, 'Ds_Merchant_UrlKo', getValue('#url_ko'));
        }

        Object.keys(merchantParameters).forEach((key) => {
            if (merchantParameters[key] === '') {
                delete merchantParameters[key];
            }
        });

        return merchantParameters;
    }

    function updatePreview() {
        const entorno = getSelectedRadioValue('entorno') || 'SIS-T';
        const signatureType = getSignatureType();
        const flow = getSelectedRadioValue('flujo_bizum') || 'rest';

        if (previewEntorno) {
            previewEntorno.textContent = entorno;
        }

        if (previewSignature) {
            previewSignature.textContent = getSignatureLabel(signatureType);
        }

        if (previewFlujo) {
            previewFlujo.textContent = getFlowLabel(flow);
        }

        if (merchantPreview) {
            merchantPreview.textContent = JSON.stringify(collectMerchantParameters(), null, 2);
        }
    }

    function updateSignatureInfo() {
        const signatureType = getSignatureType();

        if (signatureHelp) {
            signatureHelp.textContent = signatureType === 'sha512'
                ? 'Se usará la librería signatureUtils512 para generar la firma SHA512.'
                : 'Se usará la librería apiRedsys.php para generar la firma SHA256.';
        }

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

            const data = await response.json();

            if (!data.ok) {
                throw new Error(data.error || 'No se pudieron cargar las plantillas.');
            }

            commerceTemplates = {};
            plantillasContainer.innerHTML = '';

            if (!data.plantillas || data.plantillas.length === 0) {
                plantillasContainer.innerHTML = '<p class="field-hint">No hay plantillas activas configuradas.</p>';
                return;
            }

            data.plantillas.forEach((template, index) => {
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
                applyTemplate(selected.value);
            }

            $$('input[name="plantilla"]').forEach(input => {
                input.addEventListener('change', function () {
                    applyTemplate(this.value);
                });
            });
        } catch (err) {
            console.error('Error cargando plantillas:', err);
            plantillasContainer.innerHTML = '<p class="field-hint" style="color: red;">Error cargando plantillas.</p>';
        }
    }

    function applyTemplate(templateCode) {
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

    function hideAllResults() {
        rtpCheckResult.hidden = true;
        bizumResponseBox.hidden = true;
        rtpStatus.innerHTML = '';
        bizumResponse.innerHTML = '';
        updatePreview();
    }

    async function verificarRTP() {
        hideAllResults();

        const merchantCode = getValue('#ds_merchantCode');
        const terminal = getValue('#ds_terminal');
        const secret = getValue('#ds_secret');
        const order = getValue('#order');
        const amount = getValue('#amount');
        const bizumMobile = getValue('#bizum_mobile');
        const entorno = getSelectedRadioValue('entorno');
        const signatureType = getSignatureType();

        if (!merchantCode || !terminal || !secret || !order || !bizumMobile) {
            alert('Rellena los campos obligatorios: FUC, Terminal, Contraseña, Orden y Teléfono Bizum.');
            return;
        }

        try {
            const response = await fetch(`${getBasePath()}api/verificar_rtp_bizum.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json; charset=utf-8'
                },
                body: JSON.stringify({
                    Ds_Merchant_MerchantCode: merchantCode,
                    Ds_Merchant_Terminal: terminal,
                    Ds_Merchant_Order: order,
                    Ds_Merchant_Amount: amount,
                    Ds_Merchant_Bizum_MobileNumber: bizumMobile,
                    env: entorno,
                    signature_type: signatureType,
                    secret: secret
                })
            });

            const data = await response.json();

            if (data.error) {
                alert(`Error: ${data.error}`);
                return;
            }

            rtpCheckResult.hidden = false;

            const rtpResponse = data.rtp_response || {};
            const status = rtpResponse.Ds_RtpStatus || 'DESCONOCIDO';
            const responseCode = rtpResponse.Ds_RtpResponse || '';
            const description = rtpResponse.Ds_RtpDescription || '';

            const statusBadge = status === 'OK' ? 'badge-success' : 'badge-error';

            rtpStatus.innerHTML = `
                <div class="form-group form-group-full">
                    <h3>Estado RTP</h3>
                    <p><strong>Estado:</strong> <span class="badge ${statusBadge}">${escapeHtml(status)}</span></p>
                    <p><strong>Código Bizum:</strong> ${escapeHtml(responseCode)}</p>
                    <p><strong>Descripción:</strong> ${escapeHtml(description)}</p>
                    <p><strong>Importe:</strong> ${escapeHtml(rtpResponse.Ds_Amount || amount)} céntimos</p>
                </div>
            `;

            if (status === 'OK' && responseCode === 'BIZ00000') {
                $('#btnEnviarBizum').disabled = false;
                rtpStatus.innerHTML += `
                    <div class="form-group form-group-full" style="margin-top: 10px;">
                        <div style="padding: 10px; background: #d4edda; border-radius: 4px; color: #155724; border: 1px solid #c3e6cb;">
                            ✓ El cliente tiene Bizum/RTP activado. Puedes proceder con el pago REST.
                        </div>
                    </div>
                `;
            } else {
                $('#btnEnviarBizum').disabled = true;
                rtpStatus.innerHTML += `
                    <div class="form-group form-group-full" style="margin-top: 10px;">
                        <div style="padding: 10px; background: #f8d7da; border-radius: 4px; color: #721c24; border: 1px solid #f5c6cb;">
                            ⚠ El cliente no tiene Bizum/RTP activado o la operación no es válida. Usa redirección en su lugar.
                        </div>
                    </div>
                `;
            }
        } catch (err) {
            console.error('Error en RTP Check:', err);
            alert(`Error en RTP Check: ${err.message}`);
        }
    }

    async function enviarBizum() {
        hideAllResults();

        const merchantCode = getValue('#ds_merchantCode');
        const terminal = getValue('#ds_terminal');
        const secret = getValue('#ds_secret');
        const order = getValue('#order');
        const amount = getValue('#amount');
        const bizumMobile = getValue('#bizum_mobile');
        const transactionType = getValue('#transaction_type');
        const currency = getValue('#ds_currency');
        const merchantUrl = getValue('#merchant_url');
        const entorno = getSelectedRadioValue('entorno');
        const signatureType = getSignatureType();
        const flujo = getSelectedRadioValue('flujo_bizum');
        const consumerLanguage = getValue('#consumer_language');
        const urlOk = getValue('#url_ok');
        const urlKo = getValue('#url_ko');

        if (!merchantCode || !terminal || !secret || !order || !amount || !bizumMobile) {
            alert('Rellena los campos obligatorios.');
            return;
        }

        try {
            let endpoint = '';
            let requestData = {
                Ds_Merchant_MerchantCode: merchantCode,
                Ds_Merchant_Terminal: terminal,
                Ds_Merchant_Order: order,
                Ds_Merchant_Amount: amount,
                Ds_Merchant_Currency: currency,
                Ds_Merchant_TransactionType: transactionType,
                Ds_Merchant_Bizum_MobileNumber: bizumMobile,
                Ds_Merchant_PayMethods: 'z',
                env: entorno,
                signature_type: signatureType,
                secret: secret
            };

            if (flujo === 'rest') {
                endpoint = `${getBasePath()}api/enviar_rest_bizum.php`;
                requestData.Ds_Merchant_MerchantURL = merchantUrl;
            } else {
                endpoint = `${getBasePath()}api/enviar_redireccion_bizum.php`;
                requestData.Ds_Merchant_MerchantURL = merchantUrl;
                requestData.Ds_Merchant_ConsumerLanguage = consumerLanguage;
                if (urlOk) requestData.Ds_Merchant_UrlOk = urlOk;
                if (urlKo) requestData.Ds_Merchant_UrlKo = urlKo;
            }

            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json; charset=utf-8'
                },
                body: JSON.stringify(requestData)
            });

            const data = await response.json();

            if (data.error) {
                alert(`Error: ${data.error}`);
                return;
            }

            bizumResponseBox.hidden = false;

            if (flujo === 'rest') {
                const respuesta = data.response || {};
                const resultText = `${respuesta.Ds_Response || 'Sin respuesta'} - ${respuesta.Ds_RtpDescription || ''}`;

                bizumResponse.innerHTML = `
                    <div class="form-group form-group-full">
                        <h3>Respuesta REST</h3>
                        <p><strong>Estado:</strong> <span class="badge badge-info">${escapeHtml(resultText)}</span></p>
                        <p><strong>Order:</strong> ${escapeHtml(respuesta.Ds_Order || '')}</p>
                        <p><strong>Importe:</strong> ${escapeHtml(respuesta.Ds_Amount || '')} céntimos</p>
                        <p><strong>Código Respuesta:</strong> ${escapeHtml(respuesta.Ds_Response || '')}</p>
                        <p><strong>IdOper Bizum:</strong> ${escapeHtml(respuesta.Ds_Bizum_IdOper || '')}</p>
                        <textarea rows="6" class="mono-textarea" readonly>${JSON.stringify(respuesta, null, 2)}</textarea>
                    </div>
                `;
            } else {
                bizumResponse.innerHTML = `
                    <div class="form-group form-group-full">
                        <h3>Redirección Bizum</h3>
                        <p>Se abrirá el formulario de pago de Bizum en una nueva ventana.</p>
                        <p><strong>URL:</strong></p>
                        <input type="text" value="${escapeHtml(data.redirect_url || '')}" readonly class="mono-textarea" style="height: 50px;">
                        <button type="button" onclick="window.open('${escapeHtml(data.redirect_url || '')}', 'bizum_payment', 'width=800,height=600');" class="btn-primary" style="margin-top: 10px;">
                            Abrir formulario Bizum
                        </button>
                    </div>
                `;
            }

            window.scrollTo({ top: bizumResponseBox.offsetTop - 100, behavior: 'smooth' });
        } catch (err) {
            console.error('Error enviando Bizum:', err);
            alert(`Error: ${err.message}`);
        }
    }

    function resetFormulario() {
        hideAllResults();
        $('#btnEnviarBizum').disabled = true;
        setValue('#order', generateOrder());
        setValue('#amount', '100');
        $$('input[name="plantilla"]').forEach(i => i.checked = false);
        updatePreview();
    }

    // Event Listeners
    document.addEventListener('DOMContentLoaded', () => {
        loadCommerceTemplates();
        setValue('#order', generateOrder());

        $$('input[name="entorno"]').forEach(radio => {
            radio.addEventListener('change', hideAllResults);
        });

        $$('input[name="signature_type"]').forEach(radio => {
            radio.addEventListener('change', updateSignatureInfo);
        });

        $('#btnRenewOrder').addEventListener('click', () => {
            setValue('#order', generateOrder());
            updatePreview();
        });

        $('#btnVerificarRTP').addEventListener('click', verificarRTP);
        $('#btnEnviarBizum').addEventListener('click', enviarBizum);
        $('#btnResetFormulario').addEventListener('click', resetFormulario);

        // Toggle password visibility
        $$('.password-toggle-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const input = this.previousElementSibling;
                if (input.type === 'password') {
                    input.type = 'text';
                    this.textContent = '🙈';
                } else {
                    input.type = 'password';
                    this.textContent = '👁';
                }
            });
        });

        $$('input, select, textarea').forEach((element) => {
            element.addEventListener('input', updatePreview);
            element.addEventListener('change', updatePreview);
        });

        updateSignatureInfo();
        updatePreview();
    });

})();
