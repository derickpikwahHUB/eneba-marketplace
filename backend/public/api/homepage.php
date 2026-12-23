<?php
require __DIR__ . '/../../db.php';
header('Content-Type: application/json');

$banner = $pdo->query(
    'SELECT * FROM banners ORDER BY id LIMIT 1'
)->fetch();

$deals = $pdo->query(
    'SELECT p.id, p.name, p.platform, p.region,
            MIN(o.price_cents) / CAST(100.0 AS DOUBLE PRECISION) AS price
     FROM products p JOIN offers o ON o.product_id = p.id
     GROUP BY p.id, p.name, p.platform, p.region
     ORDER BY price ASC LIMIT 6'
)->fetchAll();

$platforms = $pdo->query(
    'SELECT platform, COUNT(*) AS total
     FROM products GROUP BY platform ORDER BY platform'
)->fetchAll();

 echo json_encode([
    'banner' => $banner,
    'deals' => $deals,
    'platforms' => $platforms
]);