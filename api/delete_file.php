<?php
define('SECRET_TOKEN', 'ANCIEN_TOKEN_RETIRE');
define('UPLOAD_DIR',   realpath(__DIR__ . '/../uploads'));

header('Content-Type: application/json; charset=utf-8');

$origin = isset($_SERVER['HTTP_HOST'])
  ? (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] : '';
header('Access-Control-Allow-Origin: ' . $origin);
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: X-Token, Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$token = $_SERVER['HTTP_X_TOKEN'] ?? '';
if (!hash_equals(SECRET_TOKEN, $token)) {
    http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$name = basename($data['name'] ?? '');

if (!$name || !UPLOAD_DIR) {
    echo json_encode(['deleted' => false]); exit;
}

$target = UPLOAD_DIR . DIRECTORY_SEPARATOR . $name;
$real   = realpath($target);

// Sécurité : s'assurer que le fichier est bien dans uploads/
if ($real && strpos($real, UPLOAD_DIR . DIRECTORY_SEPARATOR) === 0 && is_file($real)) {
    unlink($real);
    echo json_encode(['deleted' => true]);
} else {
    echo json_encode(['deleted' => false]);
}
