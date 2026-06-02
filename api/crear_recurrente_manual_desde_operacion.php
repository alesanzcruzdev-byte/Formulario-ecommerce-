<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();

header('Content-Type: application/json; charset=utf-8');

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function findValueRecursive(array $array, array $keys): ?string
{
    foreach ($array as $key => $value) {
        if (in_array($key, $keys, true) && !is_array($value) && trim((string)$value) !== '') {
            return trim((string)$value);
        }

        if (is_array($value)) {
            $found = findValueRecursive($value, $keys);

            if ($found !== null) {
                return $found;
            }
        }
    }

    return null;
}

function usuarioPuedeAccederServicio(PDO $pdo, int $servicioId): bool
{
    if (($_SESSION['usuario_rol'] ?? '') === 'admin') {
        return true;
    }

    $stmt = $pdo->prepare("
        SELECT id
        FROM usuario_servicio
        WHERE usuario_id = :usuario_id
        AND servicio_id = :servicio_id
        LIMIT 1
    ");

    $stmt->execute([
        'usuario_id' => (int)($_SESSION['usuario_id'] ?? 0),
        'servicio_id' => $servicioId
    ]);

    return (bool)$stmt->fetch();
}

try {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!is_array($input)) {
        jsonResponse([
            'ok' => false,
            'error' => 'JSON de entrada no válido.'
        ], 400);
    }

    $operationId = (int)($input['operation_id'] ?? 0);
    $nombre = trim($input['nombre'] ?? '');
    $descripcion = trim($input['descripcion'] ?? '');
    $maxEjecuciones = trim((string)($input['max_ejecuciones'] ?? ''));

    $maxEjecuciones = $maxEjecuciones !== '' ? (int)$maxEjecuciones : null;

    if ($operationId <= 0) {
        jsonResponse([
            'ok' => false,
            'error' => 'Operación no informada.'
        ], 400);
    }

    if ($nombre === '') {
        jsonResponse([
            'ok' => false,
            'error' => 'Debes indicar un nombre para el pago recurrente manual.'
        ], 400);
    }

    if ($maxEjecuciones !== null && $maxEjecuciones <= 0) {
        jsonResponse([
            'ok' => false,
            'error' => 'El límite de ejecuciones debe ser superior a cero.'
        ], 400);
    }

    $stmt = $pdo->prepare("
        SELECT *
        FROM historico_operaciones
        WHERE id = :id
        LIMIT 1
    ");

    $stmt->execute([
        'id' => $operationId
    ]);

    $op = $stmt->fetch();

    if (!$op) {
        jsonResponse([
            'ok' => false,
            'error' => 'No se encontró la operación.'
        ], 404);
    }

    if (!usuarioPuedeAccederServicio($pdo, (int)$op['servicio_id'])) {
        jsonResponse([
            'ok' => false,
            'error' => 'No tienes permiso para usar esta operación.'
        ], 403);
    }

    if (strtoupper((string)$op['status']) !== 'OK') {
        jsonResponse([
            'ok' => false,
            'error' => 'Solo se puede crear un recurrente manual desde una operación OK.'
        ], 400);
    }

    $responseJson = json_decode((string)($op['response_json'] ?? ''), true);

    if (!is_array($responseJson)) {
        jsonResponse([
            'ok' => false,
            'error' => 'La operación no tiene response_json válido.'
        ], 400);
    }

    $identifier = findValueRecursive($responseJson, [
        'Ds_Merchant_Identifier',
        'DS_MERCHANT_IDENTIFIER'
    ]);

    $cofTxnid = findValueRecursive($responseJson, [
        'Ds_Merchant_Cof_Txnid',
        'Ds_Merchant_COF_TXNID',
        'DS_MERCHANT_COF_TXNID'
    ]);

    $expiryDate = findValueRecursive($responseJson, [
        'Ds_ExpiryDate',
        'DS_EXPIRYDATE'
    ]);

    $cardNumber = findValueRecursive($responseJson, [
        'Ds_Card_Number',
        'DS_CARD_NUMBER'
    ]);

    $cardLast4 = null;

    if ($cardNumber && strlen($cardNumber) >= 4) {
        $cardLast4 = substr($cardNumber, -4);
    }

    if (!$identifier) {
        jsonResponse([
            'ok' => false,
            'error' => 'La operación no contiene Ds_Merchant_Identifier. No se puede crear el recurrente manual.'
        ], 400);
    }

    $stmtDuplicado = $pdo->prepare("
        SELECT id
        FROM pagos_programados
        WHERE redsys_identifier = :redsys_identifier
        AND initial_operation_id = :initial_operation_id
        LIMIT 1
    ");

    $stmtDuplicado->execute([
        'redsys_identifier' => $identifier,
        'initial_operation_id' => $operationId
    ]);

    $duplicado = $stmtDuplicado->fetch();

    if ($duplicado) {
        jsonResponse([
            'ok' => false,
            'error' => 'Esta operación ya tiene un recurrente manual creado.',
            'pago_programado_id' => (int)$duplicado['id']
        ], 400);
    }

    $amount = (int)($op['amount'] ?? 0);
    $amountDisplay = $op['amount_display'] ?: number_format($amount / 100, 2, ',', '.') . ' €';

    $stmtInsert = $pdo->prepare("
        INSERT INTO pagos_programados (
            servicio_id,
            formulario_id,
            usuario_id,
            nombre,
            descripcion,
            canal_alta,
            modo_ejecucion,
            estado,
            pausado,
            env,
            merchant_code,
            terminal,
            currency,
            amount,
            amount_display,
            periodicidad,
            numero_pagos,
            max_ejecuciones,
            fecha_inicio,
            proxima_ejecucion,
            initial_order_id,
            initial_operation_id,
            redsys_identifier,
            redsys_cof_txnid,
            card_expiry,
            card_number_masked,
            card_last4
        ) VALUES (
            :servicio_id,
            :formulario_id,
            :usuario_id,
            :nombre,
            :descripcion,
            'historico',
            'manual',
            'activo',
            0,
            :env,
            :merchant_code,
            :terminal,
            :currency,
            :amount,
            :amount_display,
            'mensual',
            0,
            :max_ejecuciones,
            NULL,
            NULL,
            :initial_order_id,
            :initial_operation_id,
            :redsys_identifier,
            :redsys_cof_txnid,
            :card_expiry,
            :card_number_masked,
            :card_last4
        )
    ");

    $stmtInsert->execute([
        'servicio_id' => (int)$op['servicio_id'],
        'formulario_id' => $op['formulario_id'] ? (int)$op['formulario_id'] : null,
        'usuario_id' => $_SESSION['usuario_id'] ?? null,
        'nombre' => $nombre,
        'descripcion' => $descripcion !== '' ? $descripcion : null,
        'env' => (string)$op['env'],
        'merchant_code' => (string)$op['merchant_code'],
        'terminal' => (string)$op['terminal'],
        'currency' => (string)$op['currency'],
        'amount' => $amount,
        'amount_display' => $amountDisplay,
        'max_ejecuciones' => $maxEjecuciones,
        'initial_order_id' => (string)$op['order_id'],
        'initial_operation_id' => $operationId,
        'redsys_identifier' => $identifier,
        'redsys_cof_txnid' => $cofTxnid,
        'card_expiry' => $expiryDate,
        'card_number_masked' => $cardNumber,
        'card_last4' => $cardLast4
    ]);

    jsonResponse([
        'ok' => true,
        'pago_programado_id' => (int)$pdo->lastInsertId()
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'ok' => false,
        'error' => $e->getMessage()
    ], 500);
}