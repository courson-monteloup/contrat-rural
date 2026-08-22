<?php
define('SECRET_TOKEN', 'ANCIEN_TOKEN_RETIRE');

require_once __DIR__ . '/lib/db.php';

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
  return mb_substr($u, 0, 30, 'UTF-8');
}

function fetchState(PDO $pdo, string $user): ?array {
  $stmt = $pdo->prepare('SELECT json_data, rev FROM pc_state WHERE nom_utilisateur = ?');
  $stmt->execute([$user]);
  $row = $stmt->fetch();
  return $row === false ? null : $row;
}

function backupState(PDO $pdo, string $user, string $jsonData): void {
  $pdo->prepare('INSERT INTO pc_state_backups (nom_utilisateur, json_data) VALUES (?, ?)')
      ->execute([$user, $jsonData]);
  // Rotation PAR UTILISATEUR : on ne garde que les 10 dernières sauvegardes de CET
  // utilisateur, sans purger celles des autres (même logique que l'ancien fichier).
  $stmt = $pdo->prepare(
    'SELECT id FROM pc_state_backups WHERE nom_utilisateur = ? ORDER BY id DESC LIMIT 1000'
  );
  $stmt->execute([$user]);
  $ids = array_column($stmt->fetchAll(), 'id');
  $toDelete = array_slice($ids, 10);
  if ($toDelete) {
    $placeholders = implode(',', array_fill(0, count($toDelete), '?'));
    $pdo->prepare("DELETE FROM pc_state_backups WHERE id IN ($placeholders)")->execute($toDelete);
  }
}

function upsertState(PDO $pdo, string $user, string $jsonData, string $rev): void {
  $pdo->prepare(
    'INSERT INTO pc_state (nom_utilisateur, json_data, rev) VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE json_data = VALUES(json_data), rev = VALUES(rev)'
  )->execute([$user, $jsonData, $rev]);
}

$pdo = db();
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// --- Action : list ---
if ($action === 'list' && $method === 'GET') {
  $rows = $pdo->query('SELECT nom_utilisateur, UNIX_TIMESTAMP(updated_at) AS ts FROM pc_state')->fetchAll();
  $result = [];
  foreach ($rows as $row) {
    $user = $row['nom_utilisateur'];
    $result[] = [
      'user'         => $user,
      'label'        => $user !== '' ? $user : 'Partagé',
      'lastModified' => date('c', (int)$row['ts']),
    ];
  }
  usort($result, fn($a, $b) => strcmp($a['label'], $b['label']));
  echo json_encode($result);
  exit;
}

// --- Action : copy ---
if ($action === 'copy' && $method === 'POST') {
  $from = sanitizeUser($_GET['from'] ?? '');
  $to   = sanitizeUser($_GET['to']   ?? '');
  if ($to === '') { http_response_code(400); echo json_encode(['error' => 'Missing "to"']); exit; }
  $src = fetchState($pdo, $from);
  if ($src === null) { http_response_code(404); echo json_encode(['error' => 'Source not found']); exit; }
  $pdo->beginTransaction();
  try {
    $dst = fetchState($pdo, $to);
    if ($dst !== null) backupState($pdo, $to, $dst['json_data']);
    upsertState($pdo, $to, $src['json_data'], $src['rev']);
    $pdo->commit();
  } catch (Throwable $e) {
    $pdo->rollBack();
    http_response_code(500); echo json_encode(['error' => 'Copy error']); exit;
  }
  echo json_encode(['ok' => true]);
  exit;
}

// --- GET / POST sur un utilisateur ---
$user = sanitizeUser($_GET['user'] ?? '');

if ($method === 'GET') {
  $state = fetchState($pdo, $user);
  if ($state === null) { header('X-State-Rev: '); echo 'null'; exit; }
  header('X-State-Rev: ' . $state['rev']);
  echo $state['json_data'];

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
  // (X-Base-Rev, '' = pas d'état). Si l'état a changé entre-temps → 409, on
  // n'écrase pas. Clients sans en-tête (anciens) : compat, pas de contrôle.
  $baseRev = $_SERVER['HTTP_X_BASE_REV'] ?? null;
  $existing = fetchState($pdo, $user);
  $curRev = $existing !== null ? $existing['rev'] : '';
  if ($baseRev !== null && $baseRev !== $curRev) {
    http_response_code(409);
    echo json_encode(['error' => 'Conflict', 'rev' => $curRev]);
    exit;
  }
  $rev = md5($body);
  $pdo->beginTransaction();
  try {
    if ($existing !== null) backupState($pdo, $user, $existing['json_data']);
    upsertState($pdo, $user, $body, $rev);
    $pdo->commit();
  } catch (Throwable $e) {
    $pdo->rollBack();
    http_response_code(500); echo json_encode(['error' => 'Write error']); exit;
  }
  echo json_encode(['ok' => true, 'savedAt' => date('c'), 'rev' => $rev]);

} else {
  http_response_code(405); echo json_encode(['error' => 'Method not allowed']);
}
