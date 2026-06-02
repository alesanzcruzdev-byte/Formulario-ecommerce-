<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/app.php';

requireLogin();

header('Content-Type: application/json; charset=utf-8');

$stmt = $pdo->query("
    SELECT
        codigo,
        nombre,
        descripcion,
        entorno,
        merchant_code,
        terminal,
        secret_key
    FROM plantillas_comercio
    WHERE activo = 1
    ORDER BY orden ASC, nombre ASC
");

$plantillas = $stmt->fetchAll();

echo json_encode([
    'ok' => true,
    'plantillas' => $plantillas
], JSON_UNESCAPED_UNICODE);