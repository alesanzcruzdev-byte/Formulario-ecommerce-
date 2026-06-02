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
        'usuario_id' => (int)$_SESSION['usuario_id'],
        'servicio_id' => $servicioId
    ]);

    return (bool)$stmt->fetch();
}

$servicioId = (int)($_GET['servicio_id'] ?? 0);

if ($servicioId <= 0) {
    jsonResponse([
        'ok' => false,
        'error' => 'Servicio no informado.'
    ], 400);
}

if (!usuarioPuedeAccederServicio($pdo, $servicioId)) {
    jsonResponse([
        'ok' => false,
        'error' => 'No tienes permiso para consultar este histórico.'
    ], 403);
}

$limit = (int)($_GET['limit'] ?? 25);
$offset = (int)($_GET['offset'] ?? 0);

if (!in_array($limit, [10, 25, 50, 100], true)) {
    $limit = 25;
}

if ($offset < 0) {
    $offset = 0;
}

$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');
$env = trim($_GET['env'] ?? '');
$status = trim($_GET['status'] ?? '');
$order = trim($_GET['order'] ?? '');

$where = [
    'ho.servicio_id = :servicio_id'
];

$params = [
    'servicio_id' => $servicioId
];

if ($from !== '') {
    $where[] = 'DATE(ho.created_at) >= :from_date';
    $params['from_date'] = $from;
}

if ($to !== '') {
    $where[] = 'DATE(ho.created_at) <= :to_date';
    $params['to_date'] = $to;
}

if ($env !== '') {
    $where[] = 'ho.env = :env';
    $params['env'] = $env;
}

if ($status !== '') {
    $where[] = 'ho.status = :status';
    $params['status'] = $status;
}

if ($order !== '') {
    $where[] = 'ho.order_id LIKE :order_id';
    $params['order_id'] = '%' . $order . '%';
}

$whereSql = implode(' AND ', $where);

$stmtTotal = $pdo->prepare("
    SELECT COUNT(*) AS total
    FROM historico_operaciones ho
    WHERE {$whereSql}
");

$stmtTotal->execute($params);
$total = (int)($stmtTotal->fetch()['total'] ?? 0);

$sqlRows = "
    SELECT
        ho.id,
        ho.created_at,
        ho.env,
        ho.action,
        ho.order_id,
        ho.merchant_code,
        ho.terminal,
        ho.transaction_type,
        ho.currency,
        ho.amount,
        ho.amount_display,
        ho.signature_type,
        ho.signature_version,
        ho.status,
        ho.result_code,
        ho.result_text,
        ho.request_json,
        ho.response_json,
        u.nombre AS usuario_nombre,
        f.nombre AS formulario_nombre
    FROM historico_operaciones ho
    LEFT JOIN usuarios u ON u.id = ho.usuario_id
    LEFT JOIN formularios f ON f.id = ho.formulario_id
    WHERE {$whereSql}
    ORDER BY ho.created_at DESC
    LIMIT :limit OFFSET :offset
";

$stmtRows = $pdo->prepare($sqlRows);

foreach ($params as $key => $value) {
    $stmtRows->bindValue(':' . $key, $value);
}

$stmtRows->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmtRows->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmtRows->execute();

$rows = $stmtRows->fetchAll();

jsonResponse([
    'ok' => true,
    'total' => $total,
    'rows' => $rows
]);