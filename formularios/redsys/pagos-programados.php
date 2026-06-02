<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/app.php';

requireAccesoFormulario($pdo);

$stmt = $pdo->prepare("
    SELECT
        pp.id,
        pp.nombre,
        pp.descripcion,
        pp.estado,
        pp.modo_ejecucion,
        pp.max_ejecuciones,
        pp.pausado,
        pp.env,
        pp.merchant_code,
        pp.terminal,
        pp.amount_display,
        pp.periodicidad,
        pp.numero_pagos,
        pp.fecha_inicio,
        pp.proxima_ejecucion,
        pp.initial_order_id,
        pp.redsys_identifier,
        pp.redsys_cof_txnid,
        pp.card_expiry,
        pp.card_number_masked,
        pp.card_last4,
        pp.created_at,
        u.nombre AS usuario_nombre,
        COUNT(ppe.id) AS total_ejecuciones,
        SUM(CASE WHEN ppe.estado = 'ejecutado' THEN 1 ELSE 0 END) AS ejecuciones_realizadas
    FROM pagos_programados pp
    LEFT JOIN usuarios u ON u.id = pp.usuario_id
    LEFT JOIN pagos_programados_ejecuciones ppe ON ppe.pago_programado_id = pp.id
    WHERE pp.servicio_id = 1
    GROUP BY pp.id
    ORDER BY pp.created_at DESC
");

$stmt->execute();
$pagos = $stmt->fetchAll();

function formatoFecha(?string $fecha): string
{
    if (!$fecha) {
        return '—';
    }

    return date('d/m/Y', strtotime($fecha));
}

function ocultarToken(?string $token): string
{
    if (!$token) {
        return 'Pendiente';
    }

    if (strlen($token) <= 12) {
        return $token;
    }

    return substr($token, 0, 8) . '...' . substr($token, -6);
}

function badgeEstadoProgramado(string $estado): string
{
    $class = 'badge-inactive';

    if ($estado === 'activo') {
        $class = 'badge-active';
    } elseif ($estado === 'pendiente_token') {
        $class = 'badge-warning';
    } elseif ($estado === 'fallido' || $estado === 'cancelado') {
        $class = 'badge-error';
    }

    return '<span class="badge ' . $class . '">' . htmlspecialchars($estado) . '</span>';
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Pagos programados - ecomPruebas</title>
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
                        <h1>Pagos programados</h1>
                        <p>Consulta los pagos recurrentes configurados, su tokenización y próximas ejecuciones.</p>
                    </div>

                    <div class="page-actions">
                        <a href="<?= BASE_URL ?>formularios/Redsys/pagos-programados-redireccion.php" class="btn-primary-link">
                            Crear pago programado
                        </a>

                        <a href="<?= BASE_URL ?>servicios/ver.php?id=1" class="btn-secondary-link">
                            Volver al servicio
                        </a>
                    </div>
                </div>

                <section class="dashboard-summary">
                    <div class="summary-tile">
                        <span>Total programados</span>
                        <strong><?= count($pagos) ?></strong>
                    </div>

                    <div class="summary-tile">
                        <span>Activos</span>
                        <strong><?= count(array_filter($pagos, fn($p) => $p['estado'] === 'activo')) ?></strong>
                    </div>

                    <div class="summary-tile">
                        <span>Pendientes token</span>
                        <strong><?= count(array_filter($pagos, fn($p) => $p['estado'] === 'pendiente_token')) ?></strong>
                    </div>
                </section>

                <section class="table-card">
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Estado</th>
                                    <th>Modo</th>
                                    <th>Importe</th>
                                    <th>Periodicidad</th>
                                    <th>Pagos</th>
                                    <th>Próximo cobro</th>
                                    <th>Pedido inicial</th>
                                    <th>Token</th>
                                    <th>Tarjeta</th>
                                    <th>Usuario</th>
                                    <th>Opciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pagos)): ?>
                                    <tr>
                                        <td colspan="12" class="table-empty">
                                            No hay pagos programados creados.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($pagos as $pago): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($pago['nombre']) ?></strong>
                                                <?php if (!empty($pago['descripcion'])): ?>
                                                    <br>
                                                    <small><?= htmlspecialchars($pago['descripcion']) ?></small>
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <?php if ((int)($pago['pausado'] ?? 0) === 1): ?>
                                                    <span class="badge badge-warning">Pausado</span>
                                                <?php else: ?>
                                                    <?= badgeEstadoProgramado($pago['estado']) ?>
                                                <?php endif; ?>
                                            </td>

                                            <td>
                                                <?= ($pago['modo_ejecucion'] ?? 'programado') === 'manual'
                                                    ? 'Manual'
                                                    : 'Programado'
                                                ?>
                                            </td>

                                            <td><?= htmlspecialchars($pago['amount_display'] ?? '—') ?></td>

                                            <td><?= htmlspecialchars(ucfirst($pago['periodicidad'])) ?></td>

                                            <td>
                                                <?= (int)$pago['ejecuciones_realizadas'] ?>
                                                /
                                                <?= (int)$pago['numero_pagos'] ?>
                                            </td>

                                            <td><?= htmlspecialchars(formatoFecha($pago['proxima_ejecucion'])) ?></td>

                                            <td>
                                                <code class="table-code"><?= htmlspecialchars($pago['initial_order_id'] ?? '—') ?></code>
                                            </td>

                                            <td>
                                                <code class="table-code"><?= htmlspecialchars(ocultarToken($pago['redsys_identifier'] ?? null)) ?></code>
                                            </td>

                                            <td>
                                                <?php if (!empty($pago['card_last4'])): ?>
                                                    **** <?= htmlspecialchars($pago['card_last4']) ?>
                                                <?php elseif (!empty($pago['card_number_masked'])): ?>
                                                    <?= htmlspecialchars($pago['card_number_masked']) ?>
                                                <?php else: ?>
                                                    —
                                                <?php endif; ?>

                                                <?php if (!empty($pago['card_expiry'])): ?>
                                                    <br>
                                                    <small>Cad. <?= htmlspecialchars($pago['card_expiry']) ?></small>
                                                <?php endif; ?>
                                            </td>

                                            <td><?= htmlspecialchars($pago['usuario_nombre'] ?? '—') ?></td>

                                            <td>
                                                <a href="<?= BASE_URL ?>formularios/Redsys/pago-programado-detalle.php?id=<?= (int)$pago['id'] ?>" class="table-action">
                                                    Ver detalle
                                                </a>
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