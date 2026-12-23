<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../db.php';

$raw = $_GET['ids'] ?? '';
if ($raw === '') {
    echo json_encode(['items' => [], 'total' => 0]);
    exit;
}

if (!is_string($raw) || !preg_match('/^\d+(,\d+)*$/', $raw)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid offer IDs']);
    exit;
}

$ids = array_values(array_unique(array_map('intval', explode(',', $raw))));
if (count($ids) > 20) {
    http_response_code(400);
    echo json_encode(['error' => 'Too many offers']);
    exit;
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT o.id, p.name, p.platform,
    o.seller, o.price_cents, o.price_cents / CAST(100.0 AS DOUBLE PRECISION) AS price
    FROM offers o JOIN products p ON p.id = o.product_id
    WHERE o.id IN ($placeholders)");
$stmt->execute($ids);
$items = $stmt->fetchAll();
$total = array_sum(array_column($items, 'price_cents')) / 100;

echo json_encode(['items' => $items, 'total' => $total]);