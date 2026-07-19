<?php
define('SECRET_TOKEN', 'ANCIEN_TOKEN_RETIRE');
define('DATA_DIR',     __DIR__ . '/../data/');
define('BACKUP_DIR',   __DIR__ . '/../data/backups/');

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
$origin = isset($_SERVER['HTTP_HOST'])
  ? (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']
  : '';
header('Access-Control-Allow-Origin: ' . $origin);
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: X-Token, Content-Type, X-Base-Rev');
header('Access-Control-Expose-Headers: X-State-Rev');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$token = $_SERVER['HTTP_X_TOKEN'] ?? '';
if (!hash_equals(SECRET_TOKEN, $token)) {
  http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit;
}

function sanitizeUser($u) {
  $u = trim($u ?? '');
  $u = preg_replace('/[^a-zA-Z0-9\-_àâéèêëîïôùûüçÀÂÉÈÊËÎÏÔÙÛÜÇ]/u', '', $u);
  return substr($u, 0, 30);
}

function stateFile($user) {
  return DATA_DIR . ($user === '' ? 'state.json' : 'state_' . $user . '.json');
}

function atomicWrite($file, $body) {
  $dir = dirname($file);
  if (!is_dir($dir)) mkdir($dir, 0750, true);
  $tmp = $file . '.tmp.' . uniqid();
  if (file_put_contents($tmp, $body, LOCK_EX) === false) return false;
  if (!rename($tmp, $file)) { @unlink($tmp); return false; }
  return true;
}

function doBackup($file) {
  if (!file_exists($file)) return;
  if (!is_dir(BACKUP_DIR)) mkdir(BACKUP_DIR, 0750, true);
  copy($file, BACKUP_DIR . date('Y-m-d_His') . '_' . basename($file));
  // Rotation PAR UTILISATEUR : on ne garde que les 10 derniers backups de CE fichier,
  // sans purger ceux des autres utilisateurs.
  $bk = glob(BACKUP_DIR . '*_' . basename($file)) ?: []; sort($bk);
  foreach (array_slice($bk, 0, max(0, count($bk) - 10)) as $f) unlink($f);
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// --- Action : list ---
if ($action === 'list' && $method === 'GET') {
  $files = glob(DATA_DIR . 'state*.json') ?: [];
  $result = [];
  foreach ($files as $f) {
    $base = basename($f, '.json');
    $user = $base === 'state' ? '' : substr($base, 6);
    $result[] = [
      'user'         => $user,
      'label'        => $user ?: 'Partagé',
      'lastModified' => date('c', filemtime($f)),
    ];
  }
  usort($result, fn($a,$b) => strcmp($a['label'], $b['label']));
  echo json_encode($result);
  exit;
}

// --- Action : copy ---
if ($action === 'copy' && $method === 'POST') {
  $from = sanitizeUser($_GET['from'] ?? '');
  $to   = sanitizeUser($_GET['to']   ?? '');
  if ($to === '') { http_response_code(400); echo json_encode(['error' => 'Missing "to"']); exit; }
  $src = stateFile($from);
  $dst = stateFile($to);
  if (!file_exists($src)) { http_response_code(404); echo json_encode(['error' => 'Source not found']); exit; }
  doBackup($dst);
  if (!copy($src, $dst)) { http_response_code(500); echo json_encode(['error' => 'Copy error']); exit; }
  echo json_encode(['ok' => true]);
  exit;
}

// --- GET / POST sur un fichier utilisateur ---
$user = sanitizeUser($_GET['user'] ?? '');
$file = stateFile($user);

if ($method === 'GET') {
  if (!file_exists($file)) { header('X-State-Rev: '); echo 'null'; exit; }
  $c = file_get_contents($file);
  if ($c === false) { http_response_code(500); echo json_encode(['error' => 'Read error']); exit; }
  header('X-State-Rev: ' . md5($c));
  echo $c;

} elseif ($method === 'POST') {
  $body = file_get_contents('php://input');
  if (strlen($body) > 500000) {
    http_response_code(413); echo json_encode(['error' => 'Payload too large']); exit;
  }
  $d = json_decode($body);
  if ($d === null) {
    http_response_code(400); echo json_encode(['error' => 'Invalid JSON: ' . json_last_error_msg()]); exit;
  }
  if (!isset($d->items) || !is_array($d->items) || !isset($d->parametres)) {
    http_response_code(400); echo json_encode(['error' => 'Missing or invalid items/parametres']); exit;
  }
  // Verrouillage optimiste : le client renvoie la révision qu'il avait chargée
  // (X-Base-Rev, '' = pas de fichier). Si le fichier a changé entre-temps →
  // 409, on n'écrase pas. Clients sans en-tête (anciens) : compat, pas de contrôle.
  $baseRev = $_SERVER['HTTP_X_BASE_REV'] ?? null;
  if ($baseRev !== null) {
    $curRev = file_exists($file) ? md5(file_get_contents($file)) : '';
    if ($baseRev !== $curRev) {
      http_response_code(409);
      echo json_encode(['error' => 'Conflict', 'rev' => $curRev]);
      exit;
    }
  }
  doBackup($file);
  if (!atomicWrite($file, $body)) {
    http_response_code(500); echo json_encode(['error' => 'Write error']); exit;
  }
  echo json_encode(['ok' => true, 'savedAt' => date('c'), 'rev' => md5($body)]);

} else {
  http_response_code(405); echo json_encode(['error' => 'Method not allowed']);
}
