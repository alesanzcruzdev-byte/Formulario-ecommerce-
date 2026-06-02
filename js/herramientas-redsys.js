(function () {
    const byId = (id) => document.getElementById(id);

    const encodeB64 = (str) => btoa(unescape(encodeURIComponent(str)));
    const decodeB64 = (b64) => decodeURIComponent(escape(atob(b64)));

    function setOutput(message) {
        const output = byId('output');

        if (output) {
            output.value = String(message ?? '');
        } else if (message) {
            alert(String(message));
        }
    }

    function safeJsonParse(text) {
        try {
            return {
                ok: true,
                value: JSON.parse(text)
            };
        } catch (error) {
            return {
                ok: false,
                error: error?.message || String(error)
            };
        }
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

    function getSignatureType() {
        const selected = document.querySelector('input[name="signature_type"]:checked');
        return selected ? selected.value : 'sha256';
    }

    async function copyToClipboard(value) {
        if (!value) {
            return;
        }

        try {
            await navigator.clipboard.writeText(value);
        } catch (_) {
            const textarea = document.createElement('textarea');
            textarea.value = value;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            textarea.remove();
        }
    }

    function bindPasswordToggles() {
        document.querySelectorAll('.password-toggle-btn').forEach(function (button) {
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

    function bindBase64() {
        byId('btnEncodeB64').addEventListener('click', function () {
            const text = byId('b64Text').value.trim();

            if (!text) {
                return;
            }

            byId('b64Value').value = encodeB64(text);
        });

        byId('btnDecodeB64').addEventListener('click', function () {
            const value = byId('b64Value').value.trim();

            if (!value) {
                return;
            }

            try {
                byId('b64Text').value = decodeB64(value);
            } catch (error) {
                setOutput('Error decodificando Base64: ' + (error?.message || error));
            }
        });

        byId('btnSwapB64').addEventListener('click', function () {
            const text = byId('b64Text').value;
            const base64 = byId('b64Value').value;

            byId('b64Text').value = base64;
            byId('b64Value').value = text;
        });
    }

    function bindMerchantParameters() {
        byId('btnMpDecode').addEventListener('click', function () {
            const value = byId('mpB64').value.trim();

            if (!value) {
                return;
            }

            try {
                const jsonText = decodeB64(value);
                const parsed = safeJsonParse(jsonText);

                if (!parsed.ok) {
                    byId('mpJson').value = jsonText;
                    setOutput('El Base64 decodifica, pero no es JSON válido: ' + parsed.error);
                    return;
                }

                byId('mpJson').value = JSON.stringify(parsed.value, null, 2);
            } catch (error) {
                setOutput('Error decodificando MerchantParameters: ' + (error?.message || error));
            }
        });

        byId('btnMpEncode').addEventListener('click', function () {
            const text = byId('mpJson').value.trim();

            if (!text) {
                return;
            }

            const parsed = safeJsonParse(text);

            if (!parsed.ok) {
                setOutput('JSON inválido: ' + parsed.error);
                return;
            }

            byId('mpB64').value = encodeB64(JSON.stringify(parsed.value));
        });

        byId('btnMpPretty').addEventListener('click', function () {
            const text = byId('mpJson').value.trim();

            if (!text) {
                return;
            }

            const parsed = safeJsonParse(text);

            if (!parsed.ok) {
                setOutput('JSON inválido: ' + parsed.error);
                return;
            }

            byId('mpJson').value = JSON.stringify(parsed.value, null, 2);
        });

        byId('btnMpMinify').addEventListener('click', function () {
            const text = byId('mpJson').value.trim();

            if (!text) {
                return;
            }

            const parsed = safeJsonParse(text);

            if (!parsed.ok) {
                setOutput('JSON inválido: ' + parsed.error);
                return;
            }

            byId('mpJson').value = JSON.stringify(parsed.value);
        });
    }

    function bindSignature() {
        const button = byId('btnCalcSignature');

        if (!button) {
            return;
        }

        button.addEventListener('click', async function () {
            const secret = byId('sigSecret')?.value.trim() || '';
            const merchantParameters = byId('sigMpB64')?.value.trim() || '';
            const signatureType = getSignatureType();

            if (!secret || !merchantParameters) {
                if (byId('sigSignatureOut')) {
                    byId('sigSignatureOut').value = 'Faltan datos: contraseña de comercio y/o MerchantParameters.';
                } else {
                    setOutput('Faltan datos: contraseña de comercio y/o MerchantParameters.');
                }
                return;
            }

            try {
                const response = await fetch(`${getBasePath()}api/calcular_firma_redsys.php`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        secret,
                        merchantParameters,
                        signatureType
                    })
                });

                const json = await response.json();

                if (!json.ok) {
                    if (byId('sigSignatureOut')) {
                        byId('sigSignatureOut').value = json.error || 'No se pudo calcular la firma.';
                    } else {
                        setOutput(json.error || 'No se pudo calcular la firma.');
                    }
                    return;
                }

                if (byId('sigSignatureOut')) {
                    byId('sigSignatureOut').value = json.signature || '';
                } else {
                    setOutput(json.signature || '');
                }
            } catch (error) {
                const message = 'No se pudo contactar con el backend: ' + (error?.message || error);

                if (byId('sigSignatureOut')) {
                    byId('sigSignatureOut').value = message;
                } else {
                    setOutput(message);
                }
            }
        });

        byId('btnCopySignature')?.addEventListener('click', function () {
            copyToClipboard(byId('sigSignatureOut')?.value || '');
        });
    }

    function bindGeneralActions() {
        byId('btnCopyOutput')?.addEventListener('click', function () {
            copyToClipboard(byId('output')?.value || byId('sigSignatureOut')?.value || byId('fileSignatureOut')?.value || '');
        });

        byId('btnClearAll')?.addEventListener('click', function () {
            [
                'b64Text',
                'b64Value',
                'mpB64',
                'mpJson',
                'sigSecret',
                'sigMpB64',
                'sigSignatureOut',
                'fileKeyB64',
                'fileOrder',
                'fileOperationRecord',
                'fileSignatureOut',
                'output'

            ].forEach((id) => {
                const element = byId(id);

                if (element) {
                    element.value = '';
                }
            });
        });
    }

    function bindFileSignature() {
        const button = byId('btnCalcFileSignature');

        if (!button) {
            return;
        }

        button.addEventListener('click', async function () {
            const merchantKeyB64 = byId('fileKeyB64')?.value.trim() || '';
            const order = byId('fileOrder')?.value.trim() || '';
            const operationRecord = byId('fileOperationRecord')?.value.trim() || '';

            if (!merchantKeyB64 || !order || !operationRecord) {
                if (byId('fileSignatureOut')) {
                    byId('fileSignatureOut').value = 'Faltan datos para firma de fichero: clave Base64, pedido y registro Operación.';
                } else {
                    setOutput('Faltan datos para firma de fichero: clave Base64, pedido y registro Operación.');
                }
                return;
            }

            try {
                const response = await fetch(`${getBasePath()}api/calcular_firma_fichero.php`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        merchantKeyB64,
                        order,
                        operationRecord
                    })
                });

                const json = await response.json();

                if (!json.ok) {
                    if (byId('fileSignatureOut')) {
                        byId('fileSignatureOut').value = json.error || 'No se pudo calcular la firma de fichero.';
                    } else {
                        setOutput(json.error || 'No se pudo calcular la firma de fichero.');
                    }
                    return;
                }

                if (byId('fileSignatureOut')) {
                    byId('fileSignatureOut').value = json.signature || '';
                }

                //setOutput('OK: firma de fichero calculada correctamente.');
            } catch (error) {
                setOutput('No se pudo contactar con el backend: ' + (error?.message || error));
            }
        });

        byId('btnCopyFileSignature')?.addEventListener('click', function () {
            copyToClipboard(byId('fileSignatureOut')?.value || '');
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindPasswordToggles();
        bindBase64();
        bindMerchantParameters();
        bindSignature();
        bindFileSignature();
        bindGeneralActions();
    });
})();