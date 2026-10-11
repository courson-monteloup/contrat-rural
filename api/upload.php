<?php
require_once __DIR__ . '/../../portail/api/lib/auth.php';
bootSession();

define('UPLOAD_DIR',   __DIR__ . '/../uploads/');
define('MAX_SIZE',     10 * 1024 * 1024); // 10 Mo

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$origin = isset($_SERVER['HTTP_HOST'])
  ? (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] : '';
header('Access-Control-Allow-Origin: ' . $origin);
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: X-CSRF-Token, Content-Type');
header('Access-Control-Allow-Credentials: true');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$compte = requireLogin();
verifierCsrfToken();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['error' => 'Method not allowed']); exit;
}

$itemId = preg_replace('/[^a-z0-9_-]/i', '', $_POST['item_id'] ?? 'item');
if (!$itemId) $itemId = 'item';

$fileType = $_POST['file_type'] ?? 'photos';
if (!in_array($fileType, ['photos', 'devis'])) $fileType = 'photos';

if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);

// Allowed extensions per type
$allowedByType = [
    'photos' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
    'devis'  => ['pdf', 'jpg', 'jpeg', 'png']
];
$allowed = $allowedByType[$fileType] ?? $allowedByType['photos'];

// Valid MIME types per type
$validMimesByType = [
    'photos' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
    'devis'  => ['application/pdf', 'image/jpeg', 'image/png']
];
$validMimes = $validMimesByType[$fileType] ?? $validMimesByType['photos'];

$uploaded = [];

if (!isset($_FILES['files'])) {
    echo json_encode(['uploaded' => []]); exit;
}

$names  = (array)($_FILES['files']['name']);
$tmps   = (array)($_FILES['files']['tmp_name']);
$sizes  = (array)($_FILES['files']['size']);
$errors = (array)($_FILES['files']['error']);

foreach ($names as $i => $origName) {
    if ($errors[$i] !== UPLOAD_ERR_OK) continue;
    if ($sizes[$i] > MAX_SIZE) continue;

    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) continue;

    // Vérification MIME réelle
    // (pas de finfo_close : libéré automatiquement, et déprécié depuis PHP 8.5 —
    // l'avertissement affiché corrompait la réponse JSON)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $tmps[$i]);
    if (!in_array($mime, $validMimes)) continue;

    $safeName = $itemId . '_' . $fileType . '_' . substr(md5(uniqid('', true)), 0, 8) . '_'
              . preg_replace('/[^a-z0-9._-]/i', '_', basename($origName));

    if (move_uploaded_file($tmps[$i], UPLOAD_DIR . $safeName)) {
        $uploaded[] = $safeName;
    }
}

echo json_encode(['uploaded' => $uploaded]);
