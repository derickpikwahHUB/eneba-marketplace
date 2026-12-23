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

$action = $_GET['action'] ?? 'me';
if ($action === 'me') {
    respond(['user' => $_SESSION['user'] ?? null]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    respond(['error' => 'JSON POST required'], 405);
}

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    respond(['user' => null]);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input) || !is_string($input['email'] ?? null) ||
    !is_string($input['password'] ?? null)) {
    respond(['error' => 'Invalid login data'], 400);
}
$email = strtolower(trim($input['email']));
$password = $input['password'];
if (strlen($email) > 254 || str_contains($password, "\0")) {
    respond(['error' => 'Invalid login data'], 400);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
    !is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
    respond(['error' => 'Use a valid email and password of 8 to 72 bytes'], 400);
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($action === 'register') {
    if ($user) respond(['error' => 'Email already registered'], 409);
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?) RETURNING id');
    $stmt->execute([$email, $hash]);
    $user = ['id' => (int)$stmt->fetchColumn(), 'email' => $email];
    $stmt->closeCursor();
} elseif ($action === 'login') {
    if (!$user || !password_verify($password, $user['password_hash'])) {
        respond(['error' => 'Invalid email or password'], 401);
    }
} else {
    respond(['error' => 'Unknown action'], 400);
}

session_regenerate_id(true);
$_SESSION['user'] = ['id' => $user['id'], 'email' => $user['email']];
respond(['user' => $_SESSION['user']]);