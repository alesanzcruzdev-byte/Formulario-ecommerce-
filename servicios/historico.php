<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();

$usuarioId = (int)$_SESSION['usuario_id'];
$rolUsuario = $_SESSION['usuario_rol'] ?? '';
$servicioId = (int)($_GET['id'] ?? 0);

if ($servicioId <= 0) {
    header('Location: ' . BASE_URL . 'dashboard.php');
    exit;
}

if ($rolUsuario === 'admin') {
    $stmtServicio = $pdo->prepare("
        SELECT id, nombre, descripcion, activo
        FROM servicios
        WHERE id = :id
        AND activo = 1
        LIMIT 1
    ");

    $stmtServicio->execute([
        'id' => $servicioId
    ]);
} else {
    $stmtServicio = $pdo->prepare("
        SELECT s.id, s.nombre, s.descripcion, s.activo
        FROM servicios s
        INNER JOIN usuario_servicio us ON us.servicio_id = s.id
        WHERE s.id = :id
        AND us.usuario_id = :usuario_id
        AND s.activo = 1
        LIMIT 1
    ");

    $stmtServicio->execute([
        'id' => $servicioId,
        'usuario_id' => $usuarioId
    ]);
}

$servicio = $stmtServicio->fetch();

if (!$servicio) {
    http_response_code(403);
    echo 'No tienes permiso para acceder al histórico de este servicio.';
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Histórico <?= htmlspecialchars($servicio['nombre']) ?> - ecomPruebas</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= BASE_URL ?>css/estilos.css">
</head>

<body>

    <?php include __DIR__ . '/../includes/header.php'; ?>

    <div class="app-layout">

        <?php include __DIR__ . '/../includes/sidebar.php'; ?>

        <div class="main-area">

            <main class="main-content">

                <div class="page-header-actions">
                    <div class="page-title">
                        <h1>Histórico de operaciones</h1>
                        <p>Consulta de operaciones registradas para el servicio <?= htmlspecialchars($servicio['nombre']) ?>.</p>
                    </div>

                    <div class="page-actions">
                        <button id="btnRefresh" type="button" class="btn-secondary">
                            Actualizar
                        </button>

                        <button id="btnExportCsv" type="button" class="btn-primary">
                            Exportar CSV
                        </button>

                        <a href="<?= BASE_URL ?>servicios/ver.php?id=<?= (int)$servicio['id'] ?>" class="btn-secondary-link">
                            Volver al servicio
                        </a>
                    </div>
                </div>

                <section class="form-card history-filter-card">
                    <div class="history-filter-grid">
                        <div class="form-group">
                            <label for="fromDate">Desde</label>
                            <input id="fromDate" type="date">
                        </div>

                        <div class="form-group">
                            <label for="toDate">Hasta</label>
                            <input id="toDate" type="date">
                        </div>

                        <div class="form-group">
                            <label for="env">Entorno</label>
                            <select id="env">
                                <option value="">Todos</option>
                                <option value="SIS-T">SIS-T</option>
                                <option value="SIS-I">SIS-I</option>
                                <option value="SIS">SIS</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="status">Estado</label>
                            <select id="status">
                                <option value="">Todos</option>
                                <option value="CREATED">CREATED</option>
                                <option value="OK">OK</option>
                                <option value="KO">KO</option>
                                <option value="CANCELLED">CANCELLED</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="orderSearch">Buscar por pedido</label>
                            <input id="orderSearch" type="text" placeholder="Ej. 260213...">
                        </div>

                        <div class="form-group">
                            <label for="limit">Filas por página</label>
                            <select id="limit">
                                <option value="10">10</option>
                                <option value="25" selected>25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                        </div>
                    </div>

                    <div class="history-filter-actions">
                        <button id="btnApply" type="button" class="btn-primary">
                            Aplicar filtros
                        </button>

                        <button id="btnClear" type="button" class="btn-secondary">
                            Limpiar
                        </button>

                        <span id="meta" class="history-meta"></span>
                    </div>
                </section>

                <section class="table-card history-table-card">
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Terminal</th>
                                    <th>Tipo operación</th>
                                    <th>Método</th>
                                    <th>Pedido</th>
                                    <th>Resultado</th>
                                    <th>Importe</th>
                                    <th>Entorno</th>
                                    <th>Firma</th>
                                    <th>Usuario</th>
                                    <th>Opciones</th>
                                </tr>
                            </thead>
                            <tbody id="tbody">
                                <tr>
                                    <td colspan="11" class="table-empty">Cargando operaciones...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="history-pagination">
                        <div>
                            Total: <strong id="total">0</strong>
                        </div>

                        <div class="history-pagination-actions">
                            <button id="btnPrev" type="button" class="btn-secondary btn-small">
                                ◀ Anterior
                            </button>

                            <span>Página <strong id="page">1</strong></span>

                            <button id="btnNext" type="button" class="btn-secondary btn-small">
                                Siguiente ▶
                            </button>
                        </div>
                    </div>
                </section>

            </main>

            <?php include __DIR__ . '/../includes/footer.php'; ?>

        </div>
    </div>

    <div id="modal" class="history-modal" hidden>
        <div class="history-modal-card">
            <div class="history-modal-header">
                <div>
                    <h3>Detalle operación</h3>
                    <p id="modalSubtitle"></p>
                </div>

                <div class="page-actions">
                    <button id="btnShowRefund" type="button" class="btn-primary btn-small">
                        Devolver operación
                    </button>

                    <button id="btnCreateManualRecurring" type="button" class="btn-primary btn-small" hidden>
                        Crear recurrente manual
                    </button>

                    <button id="btnCloseModal" type="button" class="btn-secondary btn-small">
                        Cerrar
                    </button>
                </div>
            </div>

            <div class="history-detail-grid">
                <div>
                    <span>Entorno</span>
                    <strong id="dEnv"></strong>
                </div>

                <div>
                    <span>Estado</span>
                    <strong id="dStatus"></strong>
                </div>

                <div>
                    <span>Importe</span>
                    <strong id="dAmount"></strong>
                </div>
            </div>

            <div id="manualRecurringBox" class="form-help-box" hidden>
                <strong>Crear pago recurrente manual</strong>
                <p>
                    Se creará un pago programado en modo manual usando el token devuelto por Redsys en esta operación.
                </p>

                <div class="form-grid" style="margin-top: 16px;">
                    <div class="form-group">
                        <label for="manualRecurringName">Nombre</label>
                        <input
                            id="manualRecurringName"
                            type="text"
                            placeholder="Ej. Recurrente manual desde PayGold">
                    </div>

                    <div class="form-group">
                        <label for="manualRecurringMax">Límite de ejecuciones</label>
                        <input
                            id="manualRecurringMax"
                            type="number"
                            min="1"
                            max="999"
                            placeholder="Sin límite">
                        <small class="field-hint">
                            Opcional. Si lo dejas vacío, podrás ejecutarlo manualmente sin límite definido.
                        </small>
                    </div>

                    <div class="form-group form-group-full">
                        <label for="manualRecurringDescription">Descripción</label>
                        <input
                            id="manualRecurringDescription"
                            type="text"
                            placeholder="Referencia creada desde histórico de operaciones">
                    </div>
                </div>

                <div class="form-actions form-actions-between" style="margin-top: 16px;">
                    <button id="btnCancelManualRecurring" type="button" class="btn-secondary">
                        Cancelar
                    </button>

                    <button id="btnConfirmManualRecurring" type="button" class="btn-primary">
                        Crear recurrente manual
                    </button>
                </div>
            </div>

            <div id="refundBox" class="form-help-box" hidden>
                <strong>Devolución de operación</strong>

                <div class="form-grid" style="margin-top: 16px;">
                    <div class="form-group">
                        <label for="refundType">Tipo de devolución</label>
                        <select id="refundType">
                            <option value="total">Total</option>
                            <option value="partial">Parcial</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="refundAmount">Importe a devolver</label>
                        <input id="refundAmount" type="text" placeholder="Ej. 1,00">
                        <small class="field-hint">
                            Para devolución total se usará el importe completo de la operación original.
                        </small>
                    </div>
                </div>

                <div class="form-actions form-actions-between" style="margin-top: 16px;">
                    <button id="btnCancelRefund" type="button" class="btn-secondary">
                        Cancelar
                    </button>

                    <button id="btnConfirmRefund" type="button" class="btn-primary">
                        Confirmar devolución
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label for="dSummary">Resumen</label>
                <textarea id="dSummary" rows="5" readonly></textarea>
            </div>

            <div class="form-group">
                <label for="dRequest">Request JSON</label>
                <textarea id="dRequest" rows="8" readonly></textarea>
            </div>

            <div class="form-group">
                <label for="dResponse">Response JSON</label>
                <textarea id="dResponse" rows="8" readonly></textarea>
            </div>
        </div>
    </div>

    <script>
        window.HISTORICO_SERVICIO_ID = <?= (int)$servicio['id'] ?>;
    </script>
    <script src="<?= BASE_URL ?>js/historico-operaciones.js"></script>

</body>

</html>