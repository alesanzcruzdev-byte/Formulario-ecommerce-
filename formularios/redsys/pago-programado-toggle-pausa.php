<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/app.php';

requireAccesoFormulario($pdo, 'formularios/Redsys/pagos-programados.php');

$id = (int)($_POST['id'] ?? 0);
$accion = trim($_POST['accion'] ?? '');

if ($id <= 0 || !in_array($accion, ['pausar', 'reactivar'], true)) {
    header('Location: ' . BASE_URL . 'formularios/Redsys/pagos-programados.php');
    exit;
}

try {
    $pausado = $accion === 'pausar' ? 1 : 0;

    $stmt = $pdo->prepare("
        UPDATE pagos_programados
        SET 
            pausado = :pausado,
            updated_at = NOW()
        WHERE id = :id
        AND servicio_id = 1
        AND estado = 'activo'
    ");

    $stmt->execute([
        'pausado' => $pausado,
        'id' => $id
    ]);
} catch (Throwable $e) {
    // De momento redirigimos sin romper pantalla.
}

header('Location: ' . BASE_URL . 'formularios/Redsys/pago-programado-detalle.php?id=' . $id);
exit;