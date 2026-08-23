<?php
require_once __DIR__ . '/../../portail/api/lib/auth.php';
bootSession();

define('UPLOAD_DIR',   realpath(__DIR__ . '/../uploads'));

header('Content-Type: application/json; charset=utf-8');

$origin = isset($_SERVER['HTTP_HOST'])
  ? (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] : '';
header('Access-Control-Allow-Origin: ' . $origin);
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: X-CSRF-Token, Content-Type');
header('Access-Control-Allow-Credentials: true');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$compte = requireLogin();
verifierCsrfToken();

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
