<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/app.php';

requireAccesoFormulario($pdo, 'formularios/Redsys/pagos-programados.php');

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: ' . BASE_URL . 'formularios/Redsys/pagos-programados.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT
        pp.*,
        u.nombre AS usuario_nombre
    FROM pagos_programados pp
    LEFT JOIN usuarios u ON u.id = pp.usuario_id
    WHERE pp.id = :id
    AND pp.servicio_id = 1
    LIMIT 1
");

$stmt->execute([
    'id' => $id
]);

$pago = $stmt->fetch();

if (!$pago) {
    header('Location: ' . BASE_URL . 'formularios/Redsys/pagos-programados.php');
    exit;
}

$stmtEjecuciones = $pdo->prepare("
    SELECT
        id,
        numero_ejecucion,
        fecha_prevista,
        fecha_ejecucion,
        amount_display,
        estado,
        historico_operacion_id,
        response_json
    FROM pagos_programados_ejecuciones
    WHERE pago_programado_id = :id
    ORDER BY numero_ejecucion ASC
");

$stmtEjecuciones->execute([
    'id' => $id
]);

$ejecuciones = $stmtEjecuciones->fetchAll();

$stmtHistorico = $pdo->prepare("
    SELECT
        id,
        created_at,
        action,
        order_id,
        transaction_type,
        amount_display,
        env,
        status,
        result_code,
        result_text
    FROM historico_operaciones
    WHERE pago_programado_id = :id
    ORDER BY created_at DESC, id DESC
");

$stmtHistorico->execute([
    'id' => $id
]);

$historico = $stmtHistorico->fetchAll();

function formatoFecha(?string $fecha): string
{
    if (!$fecha) {
        return '—';
    }

    return date('d/m/Y', strtotime($fecha));
}

function formatoFechaHora(?string $fecha): string
{
    if (!$fecha) {
        return '—';
    }

    return date('d/m/Y H:i:s', strtotime($fecha));
}

function ocultarToken(?string $token): string
{
    if (!$token) {
        return 'Pendiente';
    }

    if (strlen($token) <= 18) {
        return $token;
    }

    return substr($token, 0, 10) . '...' . substr($token, -8);
}

function badgeEstado(string $estado): string
{
    $class = 'badge-inactive';

    if (in_array($estado, ['activo', 'ejecutado', 'OK'], true)) {
        $class = 'badge-active';
    } elseif (in_array($estado, ['pendiente_token', 'pendiente', 'CREATED'], true)) {
        $class = 'badge-warning';
    } elseif (in_array($estado, ['fallido', 'cancelado', 'KO', 'ERROR'], true)) {
        $class = 'badge-error';
    }

    return '<span class="badge ' . $class . '">' . htmlspecialchars($estado) . '</span>';
}

function metodoLabel(?string $action): string
{
    return match ($action) {
        'redireccion_programada_alta' => 'Alta pago programado',
        'rest_programado_mit' => 'Cobro programado REST',
        'rest_refund' => 'Devolución REST',
        'redireccion' => 'Realizar pago',
        'rest_init' => 'Iniciar petición',
        default => $action ?: '—',
    };
}

$total = count($ejecuciones);
$pendientes = count(array_filter($ejecuciones, fn($e) => $e['estado'] === 'pendiente'));
$ejecutadas = count(array_filter($ejecuciones, fn($e) => $e['estado'] === 'ejecutado'));
$fallidas = count(array_filter($ejecuciones, fn($e) => $e['estado'] === 'fallido'));

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Detalle pago programado - ecomPruebas</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>css/estilos.css">
</head>

<body>

    <?php include __DIR__ . '/../../includes/header.php'; ?>

    <div class="app-layout">

        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <div class="main-area">

            <main class="main-content">

                <div class="page-header-actions">
                    <div class="page-title">
                        <h1><?= htmlspecialchars($pago['nombre']) ?></h1>
                        <p>Detalle del pago programado, tokenización, próximas ejecuciones e histórico asociado.</p>
                    </div>

                    <div class="page-actions">
                        <?php if ($pago['estado'] === 'activo'): ?>

                            <?php if ((int)($pago['pausado'] ?? 0) === 1): ?>
                                <form
                                    method="POST"
                                    action="<?= BASE_URL ?>formularios/Redsys/pago-programado-toggle-pausa.php"
                                    onsubmit="return confirm('¿Quieres reactivar este pago programado?');">
                                    <input type="hidden" name="id" value="<?= (int)$pago['id'] ?>">
                                    <input type="hidden" name="accion" value="reactivar">

                                    <button type="submit" class="btn-primary">
                                        Reactivar programación
                                    </button>
                                </form>
                            <?php else: ?>
                                <form
                                    method="POST"
                                    action="<?= BASE_URL ?>formularios/Redsys/pago-programado-toggle-pausa.php"
                                    onsubmit="return confirm('¿Quieres pausar este pago programado? No se eliminará el token ni las ejecuciones pendientes.');">
                                    <input type="hidden" name="id" value="<?= (int)$pago['id'] ?>">
                                    <input type="hidden" name="accion" value="pausar">

                                    <button type="submit" class="btn-secondary">
                                        Pausar programación
                                    </button>
                                </form>
                            <?php endif; ?>

                            <form
                                method="POST"
                                action="<?= BASE_URL ?>formularios/Redsys/pago-programado-cancelar.php"
                                onsubmit="return confirm('¿Seguro que quieres cancelar este pago programado?');">
                                <input type="hidden" name="id" value="<?= (int)$pago['id'] ?>">
                                <button type="submit" class="btn-secondary">
                                    Cancelar programación
                                </button>
                            </form>

                            <?php if ((int)($pago['pausado'] ?? 0) === 1): ?>
                                <button type="button" class="btn-secondary" disabled title="La programación está pausada">
                                    Ejecución pausada
                                </button>
                            <?php else: ?>
                                <form
                                    method="POST"
                                    action="<?= BASE_URL ?>formularios/Redsys/pago-programado-ejecutar.php"
                                    onsubmit="return confirm('¿Quieres ejecutar ahora un pago recurrente?');">
                                    <input type="hidden" name="id" value="<?= (int)$pago['id'] ?>">

                                    <button type="submit" class="btn-primary">
                                        <?= ($pago['modo_ejecucion'] ?? 'programado') === 'manual'
                                            ? 'Ejecutar pago manual ahora'
                                            : 'Ejecutar siguiente pago ahora'
                                        ?>
                                    </button>
                                </form>
                            <?php endif; ?>

                        <?php endif; ?>

                        <a href="<?= BASE_URL ?>formularios/Redsys/pagos-programados.php" class="btn-secondary-link">
                            Volver a pagos programados
                        </a>
                    </div>
                </div>

                <section class="dashboard-summary">
                    <div class="summary-tile">
                        <span>Estado</span>
                        <strong>
                            <?= htmlspecialchars($pago['estado']) ?>
                            <?= (int)($pago['pausado'] ?? 0) === 1 ? ' · pausado' : '' ?>
                        </strong>
                    </div>

                    <div class="summary-tile">
                        <span>Próximo cobro</span>
                        <strong><?= htmlspecialchars(formatoFecha($pago['proxima_ejecucion'])) ?></strong>
                    </div>

                    <div class="summary-tile">
                        <span>Importe</span>
                        <strong><?= htmlspecialchars($pago['amount_display'] ?? '—') ?></strong>
                    </div>

                    <div class="summary-tile">
                        <span>Ejecuciones</span>
                        <strong><?= $ejecutadas ?> / <?= $total ?></strong>
                    </div>
                </section>

                <section class="form-card redsys-section" style="max-width: none; margin-bottom: 22px;">
                    <div class="section-title-inline">
                        <div>
                            <h2>Datos generales</h2>
                            <p>Configuración principal del pago programado.</p>
                        </div>

                        <?php if ((int)($pago['pausado'] ?? 0) === 1): ?>
                            <span class="badge badge-warning">Pausado</span>
                        <?php else: ?>
                            <?= badgeEstado($pago['estado']) ?>
                        <?php endif; ?>
                    </div>

                    <div class="history-detail-grid">
                        <div>
                            <span>Entorno</span>
                            <strong><?= htmlspecialchars($pago['env']) ?></strong>
                        </div>

                        <div>
                            <span>Comercio</span>
                            <strong><?= htmlspecialchars($pago['merchant_code']) ?></strong>
                        </div>

                        <div>
                            <span>Terminal</span>
                            <strong><?= htmlspecialchars($pago['terminal']) ?></strong>
                        </div>

                        <div>
                            <span>Modo ejecución</span>
                            <strong>
                                <?= ($pago['modo_ejecucion'] ?? 'programado') === 'manual'
                                    ? 'Manual bajo demanda'
                                    : 'Programada'
                                ?>
                            </strong>
                        </div>

                        <div>
                            <span>Periodicidad</span>
                            <strong>
                                <?= ($pago['modo_ejecucion'] ?? 'programado') === 'manual'
                                    ? 'No aplica'
                                    : htmlspecialchars(ucfirst($pago['periodicidad']))
                                ?>
                            </strong>
                        </div>

                        <div>
                            <span>Fecha inicio</span>
                            <strong><?= htmlspecialchars(formatoFecha($pago['fecha_inicio'])) ?></strong>
                        </div>

                        <div>
                            <span>Pedido inicial</span>
                            <strong><?= htmlspecialchars($pago['initial_order_id'] ?? '—') ?></strong>
                        </div>
                    </div>

                    <?php if (!empty($pago['descripcion'])): ?>
                        <div class="form-help-box">
                            <strong>Descripción:</strong>
                            <?= htmlspecialchars($pago['descripcion']) ?>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="form-card redsys-section" style="max-width: none; margin-bottom: 22px;">
                    <div class="section-title-inline">
                        <div>
                            <h2>Tokenización Redsys</h2>
                            <p>Datos devueltos por Redsys para las operaciones recurrentes/MIT.</p>
                        </div>
                    </div>

                    <div class="history-detail-grid">
                        <div>
                            <span>Token / referencia</span>
                            <strong><?= htmlspecialchars(ocultarToken($pago['redsys_identifier'] ?? null)) ?></strong>
                        </div>

                        <div>
                            <span>COF Txnid</span>
                            <strong><?= htmlspecialchars($pago['redsys_cof_txnid'] ?? '—') ?></strong>
                        </div>

                        <div>
                            <span>Tarjeta</span>
                            <strong><?= htmlspecialchars($pago['card_number_masked'] ?? '—') ?></strong>
                        </div>

                        <div>
                            <span>Caducidad</span>
                            <strong><?= htmlspecialchars($pago['card_expiry'] ?? '—') ?></strong>
                        </div>

                        <div>
                            <span>Canal alta</span>
                            <strong><?= htmlspecialchars($pago['canal_alta']) ?></strong>
                        </div>

                        <div>
                            <span>Usuario alta</span>
                            <strong><?= htmlspecialchars($pago['usuario_nombre'] ?? '—') ?></strong>
                        </div>
                    </div>
                </section>

                <section class="table-card" style="margin-bottom: 22px;">
                    <div class="section-card-header" style="padding: 22px 22px 0;">
                        <h2>Próximas ejecuciones</h2>
                        <p>Pagos pendientes, ejecutados o cancelados asociados a esta programación.</p>
                    </div>

                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Nº</th>
                                    <th>Fecha prevista</th>
                                    <th>Fecha ejecución</th>
                                    <th>Importe</th>
                                    <th>Estado</th>
                                    <th>Operación histórica</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($ejecuciones)): ?>
                                    <tr>
                                        <td colspan="6" class="table-empty">
                                            No hay ejecuciones programadas.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($ejecuciones as $ejecucion): ?>
                                        <tr>
                                            <td><?= (int)$ejecucion['numero_ejecucion'] ?></td>
                                            <td><?= htmlspecialchars(formatoFecha($ejecucion['fecha_prevista'])) ?></td>
                                            <td><?= htmlspecialchars(formatoFechaHora($ejecucion['fecha_ejecucion'])) ?></td>
                                            <td><?= htmlspecialchars($ejecucion['amount_display'] ?? '—') ?></td>
                                            <td><?= badgeEstado($ejecucion['estado']) ?></td>
                                            <td>
                                                <?php if (!empty($ejecucion['historico_operacion_id'])): ?>
                                                    #<?= (int)$ejecucion['historico_operacion_id'] ?>
                                                <?php else: ?>
                                                    —
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="table-card">
                    <div class="section-card-header" style="padding: 22px 22px 0;">
                        <h2>Histórico asociado</h2>
                        <p>Operaciones Redsys vinculadas a esta programación.</p>
                    </div>

                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Método</th>
                                    <th>Tipo operación</th>
                                    <th>Pedido</th>
                                    <th>Importe</th>
                                    <th>Estado</th>
                                    <th>Respuesta</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($historico)): ?>
                                    <tr>
                                        <td colspan="7" class="table-empty">
                                            No hay operaciones asociadas.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($historico as $op): ?>
                                        <tr>
                                            <td><?= htmlspecialchars(formatoFechaHora($op['created_at'])) ?></td>
                                            <td><?= htmlspecialchars(metodoLabel($op['action'])) ?></td>
                                            <td><?= htmlspecialchars($op['transaction_type'] ?? '—') ?></td>
                                            <td><code class="table-code"><?= htmlspecialchars($op['order_id'] ?? '—') ?></code></td>
                                            <td><?= htmlspecialchars($op['amount_display'] ?? '—') ?></td>
                                            <td><?= badgeEstado($op['status']) ?></td>
                                            <td>
                                                <?= htmlspecialchars($op['result_code'] ?? '') ?>
                                                <?= htmlspecialchars($op['result_text'] ?? '') ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

            </main>

            <?php include __DIR__ . '/../../includes/footer.php'; ?>

        </div>
    </div>

</body>

</html>