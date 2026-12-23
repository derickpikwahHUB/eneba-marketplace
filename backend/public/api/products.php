<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../db.php';

$sql = "SELECT p.id, p.name, p.platform, p.region,
               MIN(o.price_cents) / CAST(100.0 AS DOUBLE PRECISION) AS price
        FROM products p
        JOIN offers o ON o.product_id = p.id
        GROUP BY p.id, p.name, p.platform, p.region
        ORDER BY p.id";

$products = $pdo->query($sql)->fetchAll();



foreach (['q', 'platform', 'region', 'sort'] as $field) {
    if (isset($_GET[$field]) && !is_string($_GET[$field])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid search filter']);
        exit;
    }
}
$q = strtolower(trim(substr($_GET['q'] ?? '', 0, 100)));
$platform = $_GET['platform'] ?? '';
$region = $_GET['region'] ?? '';

$products = array_values(array_filter($products, function ($p) use ($q, $platform, $region) {
    $name = strtolower($p['name']);
    $matches = $q === '' || str_contains($name, $q);

    foreach (explode(' ', $name) as $word) {
        if (strlen($q) >= 3 && levenshtein($word, $q) <= 1) {
            $matches = true;
        }
    }

    return $matches
        && ($platform === '' || $p['platform'] === $platform)
        && ($region === '' || $p['region'] === $region);
}));
$sort = $_GET['sort'] ?? '';

if ($sort === 'price-low') {
    usort($products, fn($a, $b) => $a['price'] <=> $b['price']);
} elseif ($sort === 'price-high') {
    usort($products, fn($a, $b) => $b['price'] <=> $a['price']);
}
echo json_encode($products);