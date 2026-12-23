<?php
$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0775, true);
}

$pdo = new PDO('sqlite:' . $dataDir . '/marketplace.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');

$pdo->exec("CREATE TABLE IF NOT EXISTS products (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL,
    platform TEXT NOT NULL,
    region TEXT NOT NULL
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS offers (
    id INTEGER PRIMARY KEY,
    product_id INTEGER NOT NULL REFERENCES products(id),
    seller TEXT NOT NULL,
    price_cents INTEGER NOT NULL CHECK (price_cents >= 0)
)");

$pdo->exec("INSERT OR IGNORE INTO products VALUES
    (1, 'Galaxy Quest', 'PC', 'Global'),
    (2, 'Speed Legends', 'Xbox', 'Europe'),
    (3, 'Shadow Kingdom', 'PlayStation', 'Global')");

$pdo->exec("INSERT OR IGNORE INTO offers VALUES
    (1, 1, 'Game Store', 1999),
    (2, 1, 'Digital Games', 2199),
    (3, 2, 'Game Store', 2499),
    (4, 2, 'Digital Games', 2799),
    (5, 3, 'Game Store', 1499),
    (6, 3, 'Digital Games', 1699)");

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(id),
    total_cents INTEGER NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL REFERENCES orders(id),
    offer_id INTEGER NOT NULL REFERENCES offers(id),
    product_name TEXT NOT NULL,
    seller TEXT NOT NULL,
    price_cents INTEGER NOT NULL,
    digital_key TEXT NOT NULL UNIQUE
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS banners (
    id INTEGER PRIMARY KEY,
    title TEXT NOT NULL,
    subtitle TEXT NOT NULL,
    product_id INTEGER REFERENCES products(id)
)");

$pdo->exec("INSERT OR IGNORE INTO banners VALUES
    (1, 'Discover your next adventure',
    'Explore amazing game deals from different sellers.', 1)");