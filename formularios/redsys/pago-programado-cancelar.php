<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/app.php';

requireLogin();

$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    header('Location: ' . BASE_URL . 'formularios/Redsys/pagos-programados.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        UPDATE pagos_programados
        SET 
            estado = 'cancelado',
            updated_at = NOW()
        WHERE id = :id
        AND servicio_id = 1
        AND estado IN ('activo', 'pendiente_token')
    ");

    $stmt->execute([
        'id' => $id
    ]);

    $stmtEjecuciones = $pdo->prepare("
        UPDATE pagos_programados_ejecuciones
        SET 
            estado = 'cancelado',
            updated_at = NOW()
        WHERE pago_programado_id = :id
        AND estado = 'pendiente'
    ");

    $stmtEjecuciones->execute([
        'id' => $id
    ]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

header('Location: ' . BASE_URL . 'formularios/Redsys/pago-programado-detalle.php?id=' . $id);
exit;