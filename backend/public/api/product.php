<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../db.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid product ID']);
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    echo json_encode(['error' => 'Product not found']);
    exit;
}

$stmt = $pdo->prepare('SELECT id, seller, price_cents / CAST(100.0 AS DOUBLE PRECISION) AS price
    FROM offers WHERE product_id = ? ORDER BY price_cents');
$stmt->execute([$id]);
$product['offers'] = $stmt->fetchAll();

echo json_encode($product);