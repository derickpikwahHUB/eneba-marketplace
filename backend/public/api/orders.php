<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../db.php';

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => getenv('RENDER') === 'true' || !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'path' => '/'
]);
session_start();

function respond($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

$user = $_SESSION['user'] ?? null;
if (!$user) respond(['error' => 'Please log in first'], 401);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare('SELECT o.id AS order_id, o.created_at,
        i.product_name, i.seller, i.price_cents / CAST(100.0 AS DOUBLE PRECISION) AS price,
        i.digital_key FROM orders o JOIN order_items i ON i.order_id = o.id
        WHERE o.user_id = ? ORDER BY o.id DESC');
    $stmt->execute([$user['id']]);
    respond(['orders' => $stmt->fetchAll()]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    respond(['error' => 'JSON POST required'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$ids = $input['ids'] ?? [];
if (!is_array($ids) || count($ids) === 0 || count($ids) > 20) {
    respond(['error' => 'Invalid cart'], 400);
}
foreach ($ids as $id) {
    if (!is_int($id) || $id < 1) respond(['error' => 'Invalid offer'], 400);
}
$ids = array_values(array_unique($ids));
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT o.id, p.name, o.seller, o.price_cents
    FROM offers o JOIN products p ON p.id = o.product_id
    WHERE o.id IN ($placeholders)");
$stmt->execute($ids);
$items = $stmt->fetchAll();
if (count($items) !== count($ids)) respond(['error' => 'Offer not found'], 400);

$total = array_sum(array_column($items, 'price_cents'));
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('INSERT INTO orders (user_id, total_cents) VALUES (?, ?) RETURNING id');
    $stmt->execute([$user['id'], $total]);
    $orderId = (int)$stmt->fetchColumn();
    $stmt->closeCursor();
    $stmt = $pdo->prepare('INSERT INTO order_items
        (order_id, offer_id, product_name, seller, price_cents, digital_key)
        VALUES (?, ?, ?, ?, ?, ?)');
    $keys = [];
    foreach ($items as $item) {
        $key = 'DEMO-' . strtoupper(bin2hex(random_bytes(8)));
        $stmt->execute([$orderId, $item['id'], $item['name'],
            $item['seller'], $item['price_cents'], $key]);
        $keys[] = ['name' => $item['name'], 'key' => $key];
    }
    $pdo->commit();
    respond(['order_id' => $orderId, 'total' => $total / 100, 'keys' => $keys], 201);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    respond(['error' => 'Checkout failed'], 500);
}