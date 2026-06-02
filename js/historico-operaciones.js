(function () {
    const byId = (id) => document.getElementById(id);

    const state = {
        page: 1,
        limit: 25,
        total: 0,
        lastRows: [],
        currentDetail: null
    };

    function fmtDate(iso) {
        if (!iso) {
            return '';
        }

        const raw = String(iso).replace(' ', 'T');
        const d = new Date(raw);

        if (Number.isNaN(d.getTime())) {
            return iso;
        }

        const pad = (n) => String(n).padStart(2, '0');

        return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
    }

    function badge(status) {
        const s = String(status || 'UNKNOWN').toUpperCase();

        if (s === 'OK') {
            return '<span class="badge badge-active">OK</span>';
        }

        if (s === 'KO') {
            return '<span class="badge badge-error">KO</span>';
        }

        if (s === 'CANCELLED') {
            return '<span class="badge badge-warning">CANCELLED</span>';
        }

        if (s === 'CREATED') {
            return '<span class="badge badge-role">CREATED</span>';
        }

        return `<span class="badge badge-inactive">${escapeHtml(s)}</span>`;
    }

    function methodLabel(action) {
        const value = String(action || '').toLowerCase();

        const labels = {
            redireccion: 'Realizar pago',
            rest_init: 'Iniciar petición',
            rest_auth: 'Autorización REST',
            rest_confirm: 'Confirmación REST',
            rest_refund: 'Devolución REST',
            rest_query: 'Consulta REST',
            redireccion_programada_alta: 'Alta pago programado',
            rest_programado_mit: 'Cobro programado REST',
            paygold_rest: 'PayGold REST',
            rest_cancel: 'Anulación REST'
        };

        return labels[value] || action || '—';
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function amountToCents(value) {
        const clean = String(value || '')
            .replace(/\./g, '')
            .replace(',', '.')
            .trim();

        const number = Number(clean);

        if (!Number.isFinite(number) || number <= 0) {
            return 0;
        }

        return Math.round(number * 100);
    }

    function buildQuery() {
        const from = byId('fromDate').value.trim();
        const to = byId('toDate').value.trim();
        const env = byId('env').value.trim();
        const status = byId('status').value.trim();
        const order = byId('orderSearch').value.trim();

        const limit = parseInt(byId('limit').value || '25', 10) || 25;
        state.limit = limit;

        const offset = (state.page - 1) * state.limit;

        const qs = new URLSearchParams();

        qs.set('servicio_id', String(window.HISTORICO_SERVICIO_ID || ''));
        qs.set('limit', String(state.limit));
        qs.set('offset', String(offset));

        if (from) qs.set('from', from);
        if (to) qs.set('to', to);
        if (env) qs.set('env', env);
        if (status) qs.set('status', status);
        if (order) qs.set('order', order);

        return qs.toString();
    }

    function setMeta() {
        const start = state.total === 0 ? 0 : ((state.page - 1) * state.limit + 1);
        const end = Math.min(state.total, state.page * state.limit);

        byId('meta').textContent = `Mostrando ${start}-${end} de ${state.total}`;
        byId('page').textContent = String(state.page);
        byId('total').textContent = String(state.total);

        const maxPage = Math.max(1, Math.ceil(state.total / state.limit));

        byId('btnPrev').disabled = state.page <= 1;
        byId('btnNext').disabled = state.page >= maxPage;
    }

    function render(rows) {
        const tbody = byId('tbody');
        tbody.innerHTML = '';

        if (!rows || rows.length === 0) {
            tbody.innerHTML = `
    <tr>
        <td colspan="11" class="table-empty">
            No hay operaciones para los filtros seleccionados.
        </td>
    </tr>
`;
            return;
        }

        rows.forEach((row, index) => {
            const result = row.result_text
                ? `${row.result_text}${row.result_code ? ' (' + row.result_code + ')' : ''}`
                : (row.result_code ? `Código ${row.result_code}` : '');

            const tr = document.createElement('tr');

            tr.innerHTML = `
                <td>${escapeHtml(fmtDate(row.created_at))}</td>
<td>${escapeHtml(row.terminal ?? '')}</td>
<td>${escapeHtml(row.transaction_type ?? '')}</td>
<td>${escapeHtml(methodLabel(row.action))}</td>
<td><code class="table-code">${escapeHtml(row.order_id ?? '')}</code></td>
<td>${badge(row.status)} <span class="history-result-text">${escapeHtml(result)}</span></td>
<td>${escapeHtml(row.amount_display ?? '')}</td>
<td>${escapeHtml(row.env ?? '')}</td>
<td>${escapeHtml(row.signature_version ?? row.signature_type ?? '')}</td>
<td>${escapeHtml(row.usuario_nombre ?? '—')}</td>
<td>
    <button type="button" class="table-action history-detail-btn" data-detail="${index}">
        Ver
    </button>
</td>
            `;

            tbody.appendChild(tr);
        });

        tbody.querySelectorAll('button[data-detail]').forEach((button) => {
            button.addEventListener('click', function () {
                const index = parseInt(button.getAttribute('data-detail'), 10);
                openDetail(state.lastRows[index]);
            });
        });
    }

    function parseJsonSafe(value) {
        try {
            return JSON.parse(value || '{}');
        } catch (error) {
            return {};
        }
    }

    function findValueRecursive(object, keys) {
        if (!object || typeof object !== 'object') {
            return null;
        }

        for (const [key, value] of Object.entries(object)) {
            if (keys.includes(key) && value !== null && value !== undefined && String(value).trim() !== '') {
                return String(value).trim();
            }

            if (value && typeof value === 'object') {
                const found = findValueRecursive(value, keys);

                if (found) {
                    return found;
                }
            }
        }

        return null;
    }

    function operationHasRecurringToken(row) {
        const response = parseJsonSafe(row.response_json);

        const token = findValueRecursive(response, [
            'Ds_Merchant_Identifier',
            'DS_MERCHANT_IDENTIFIER'
        ]);

        return Boolean(token);
    }

    function openDetail(row) {
        if (!row) {
            return;
        }

        state.currentDetail = row;

        const refundBox = byId('refundBox');
        if (refundBox) {
            refundBox.hidden = true;
        }

        const btnShowRefund = byId('btnShowRefund');
        if (btnShowRefund) {
            const canRefund =
                String(row.transaction_type || '') === '0' &&
                String(row.status || '').toUpperCase() === 'OK' &&
                Number(row.amount || 0) > 0;

            btnShowRefund.hidden = !canRefund;
        }

        const manualRecurringBox = byId('manualRecurringBox');

        if (manualRecurringBox) {
            manualRecurringBox.hidden = true;
        }

        const btnCreateManualRecurring = byId('btnCreateManualRecurring');

        if (btnCreateManualRecurring) {
            const canCreateManualRecurring =
                String(row.status || '').toUpperCase() === 'OK' &&
                operationHasRecurringToken(row);

            btnCreateManualRecurring.hidden = !canCreateManualRecurring;
        }

        byId('modalSubtitle').textContent = `ID ${row.id} · Pedido ${row.order_id}`;
        byId('dEnv').textContent = row.env || '';
        byId('dStatus').textContent = row.status || '';
        byId('dAmount').textContent = row.amount_display || '';

        if (byId('refundType')) {
            byId('refundType').value = 'total';
        }

        if (byId('refundAmount')) {
            const amount = Number(row.amount || 0) / 100;
            byId('refundAmount').value = amount.toFixed(2).replace('.', ',');
            byId('refundAmount').disabled = true;
        }

        byId('dSummary').value = JSON.stringify(row, null, 2);
        byId('dRequest').value = row.request_json || '(sin request registrado)';
        byId('dResponse').value = row.response_json || '(sin response registrado todavía)';

        byId('modal').hidden = false;
    }

    function closeDetail() {
        byId('modal').hidden = true;
    }

    async function fetchData() {
        const qs = buildQuery();
        const url = `${window.location.origin}${getBasePath()}api/operaciones_servicio.php?${qs}`;

        const response = await fetch(url, {
            credentials: 'same-origin'
        });

        const json = await response.json();

        if (!json.ok) {
            throw new Error(json.error || 'Error cargando operaciones');
        }

        state.total = json.total || 0;
        state.lastRows = json.rows || [];

        render(state.lastRows);
        setMeta();
    }

    function getBasePath() {
        const path = window.location.pathname;
        const marker = '/servicios/';

        const pos = path.indexOf(marker);

        if (pos === -1) {
            return '/ecomPruebas/';
        }

        return path.substring(0, pos + 1);
    }

    function exportCsv() {
        const rows = state.lastRows || [];

        const headers = [
            'created_at',
            'env',
            'action',
            'order_id',
            'merchant_code',
            'terminal',
            'transaction_type',
            'currency',
            'amount_display',
            'signature_version',
            'status',
            'result_code',
            'result_text',
            'usuario_nombre'
        ];

        const escapeCsv = (value) => `"${String(value ?? '').replaceAll('"', '""')}"`;
        const lines = [];

        lines.push(headers.join(','));

        rows.forEach((row) => {
            lines.push(headers.map((header) => escapeCsv(row[header])).join(','));
        });

        const blob = new Blob([lines.join('\n')], {
            type: 'text/csv;charset=utf-8'
        });

        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `operaciones_${new Date().toISOString().slice(0, 10)}.csv`;
        a.click();

        URL.revokeObjectURL(a.href);
    }

    function setDefaultDates() {
        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0');
        const dd = String(today.getDate()).padStart(2, '0');
        const iso = `${yyyy}-${mm}-${dd}`;

        byId('fromDate').value = iso;
        byId('toDate').value = iso;
    }

    async function refundCurrentOperation() {
        const row = state.currentDetail;

        if (!row) {
            alert('No hay operación seleccionada.');
            return;
        }

        const refundType = byId('refundType')?.value || 'total';
        let refundAmount = null;

        if (refundType === 'partial') {
            refundAmount = amountToCents(byId('refundAmount')?.value || '');

            if (refundAmount <= 0) {
                alert('Indica un importe válido para la devolución parcial.');
                return;
            }

            if (refundAmount > Number(row.amount || 0)) {
                alert('El importe parcial no puede ser superior al importe original.');
                return;
            }
        }

        const confirmText = refundType === 'total'
            ? `Vas a devolver el importe total del pedido ${row.order_id}. ¿Continuar?`
            : `Vas a devolver ${byId('refundAmount').value} € del pedido ${row.order_id}. ¿Continuar?`;

        if (!confirm(confirmText)) {
            return;
        }

        try {
            const response = await fetch(`${getBasePath()}api/devolver_operacion.php`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    operation_id: row.id,
                    refund_type: refundType,
                    refund_amount: refundAmount
                })
            });

            const json = await response.json();

            if (!json.ok) {
                alert(json.error || 'No se pudo realizar la devolución.');
                return;
            }

            alert('Devolución enviada y guardada en histórico.');

            closeDetail();
            fetchData().catch((error) => alert(error.message));
        } catch (error) {
            alert('No se pudo contactar con el backend de devolución.');
        }
    }

    async function createManualRecurringFromCurrentOperation() {
        const row = state.currentDetail;

        if (!row) {
            alert('No hay operación seleccionada.');
            return;
        }

        const nombre = byId('manualRecurringName')?.value?.trim() || '';
        const descripcion = byId('manualRecurringDescription')?.value?.trim() || '';
        const maxEjecuciones = byId('manualRecurringMax')?.value?.trim() || '';

        if (!nombre) {
            alert('Indica un nombre para el recurrente manual.');
            return;
        }

        if (!confirm('Se creará un pago recurrente manual desde esta operación. ¿Continuar?')) {
            return;
        }

        try {
            const response = await fetch(`${getBasePath()}api/crear_recurrente_manual_desde_operacion.php`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    operation_id: row.id,
                    nombre,
                    descripcion,
                    max_ejecuciones: maxEjecuciones
                })
            });

            const json = await response.json();

            if (!json.ok) {
                alert(json.error || 'No se pudo crear el recurrente manual.');
                return;
            }

            alert('Recurrente manual creado correctamente.');

            window.location.href = `${getBasePath()}formularios/Redsys/pago-programado-detalle.php?id=${json.pago_programado_id}`;
        } catch (error) {
            alert('No se pudo contactar con el backend.');
        }
    }

    function bindEvents() {
        byId('btnApply').addEventListener('click', function () {
            state.page = 1;
            fetchData().catch((error) => alert(error.message));
        });

        byId('btnClear').addEventListener('click', function () {
            byId('fromDate').value = '';
            byId('toDate').value = '';
            byId('env').value = '';
            byId('status').value = '';
            byId('orderSearch').value = '';
            byId('limit').value = '25';
            state.page = 1;

            fetchData().catch((error) => alert(error.message));
        });

        byId('btnPrev').addEventListener('click', function () {
            if (state.page > 1) {
                state.page--;
                fetchData().catch((error) => alert(error.message));
            }
        });

        byId('btnNext').addEventListener('click', function () {
            const maxPage = Math.max(1, Math.ceil(state.total / state.limit));

            if (state.page < maxPage) {
                state.page++;
                fetchData().catch((error) => alert(error.message));
            }
        });

        byId('btnRefresh').addEventListener('click', function () {
            fetchData().catch((error) => alert(error.message));
        });

        byId('btnExportCsv').addEventListener('click', exportCsv);

        byId('btnCloseModal').addEventListener('click', closeDetail);

        byId('modal').addEventListener('click', function (event) {
            if (event.target === byId('modal')) {
                closeDetail();
            }
        });

        byId('btnShowRefund')?.addEventListener('click', function () {
            const refundBox = byId('refundBox');

            if (refundBox) {
                refundBox.hidden = false;
            }

            const row = state.currentDetail;

            if (row && byId('refundAmount')) {
                const amount = Number(row.amount || 0) / 100;
                byId('refundAmount').value = amount.toFixed(2).replace('.', ',');
            }
        });

        byId('btnCancelRefund')?.addEventListener('click', function () {
            const refundBox = byId('refundBox');

            if (refundBox) {
                refundBox.hidden = true;
            }
        });

        byId('refundType')?.addEventListener('change', function () {
            const row = state.currentDetail;

            if (!row || !byId('refundAmount')) {
                return;
            }

            if (this.value === 'total') {
                const amount = Number(row.amount || 0) / 100;
                byId('refundAmount').value = amount.toFixed(2).replace('.', ',');
                byId('refundAmount').disabled = true;
            } else {
                byId('refundAmount').disabled = false;
            }
        });

        byId('btnConfirmRefund')?.addEventListener('click', refundCurrentOperation);

        byId('btnCreateManualRecurring')?.addEventListener('click', function () {
            const row = state.currentDetail;
            const box = byId('manualRecurringBox');

            if (!row || !box) {
                return;
            }

            box.hidden = false;

            const nameInput = byId('manualRecurringName');
            const descInput = byId('manualRecurringDescription');

            if (nameInput && !nameInput.value) {
                nameInput.value = `Recurrente manual pedido ${row.order_id || ''}`.trim();
            }

            if (descInput && !descInput.value) {
                descInput.value = `Creado desde operación histórica ID ${row.id}`;
            }
        });

        byId('btnCancelManualRecurring')?.addEventListener('click', function () {
            const box = byId('manualRecurringBox');

            if (box) {
                box.hidden = true;
            }
        });

        byId('btnConfirmManualRecurring')?.addEventListener('click', createManualRecurringFromCurrentOperation);
    }

    document.addEventListener('DOMContentLoaded', function () {
        setDefaultDates();
        bindEvents();

        fetchData().catch((error) => alert(error.message));
    });
})();