<?php
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/../../portail/api/lib/auth.php';
bootSession();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
$origin = isset($_SERVER['HTTP_HOST'])
  ? (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']
  : '';
header('Access-Control-Allow-Origin: ' . $origin);
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: X-CSRF-Token, Content-Type, X-Base-Rev, X-Remplace-Version');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Expose-Headers: X-State-Rev, X-State-Updated');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$compte = requireLogin();
verifierCsrfToken();

function sanitizeUser($u) {
  $u = trim($u ?? '');
  $u = preg_replace('/[^a-zA-Z0-9\-_àâéèêëîïôùûüçÀÂÉÈÊËÎÏÔÙÛÜÇ]/u', '', $u);
  return mb_substr($u, 0, 30, 'UTF-8');
}

// $forUpdate : verrou de ligne (à n'utiliser que dans une transaction) — rend le
// contrôle de révision + l'écriture atomiques entre deux sessions concurrentes.
function fetchState(PDO $pdo, string $user, bool $forUpdate = false): ?array {
  $stmt = $pdo->prepare('SELECT nom_utilisateur, json_data, rev, UNIX_TIMESTAMP(updated_at) AS ts FROM pc_state WHERE nom_utilisateur = ?'
                        . ($forUpdate ? ' FOR UPDATE' : ''));
  $stmt->execute([$user]);
  $row = $stmt->fetch();
  return $row === false ? null : $row;
}

// La collation utf8mb4_unicode_ci confond « Budget » et « budget », « Équipe » et
// « Equipe » : on refuse d'agir sur une version dont le nom exact diffère.
function nomEnCollision(?array $row, string $user): bool {
  return $row !== null && $row['nom_utilisateur'] !== $user;
}
function refuserCollision(array $row): void {
  http_response_code(409);
  echo json_encode(['error' => 'NameCollision', 'existing' => $row['nom_utilisateur']]);
  exit;
}

// Nombre de sauvegardes récentes toujours conservées, puis une par jour sur
// BACKUP_JOURS jours. Chaque modification de champ est une écriture : on ne crée
// une sauvegarde que toutes les BACKUP_INTERVALLE_MIN minutes (sinon les 30
// dernières ne couvraient qu'une demi-heure de saisie).
const BACKUP_RECENTES       = 30;
const BACKUP_JOURS          = 90;
const BACKUP_INTERVALLE_MIN = 5;

// Sauvegarde ÉPINGLÉE, jamais purgée : version écrasée par un choix explicite
// (« garder la version de cet ordinateur », import d'un fichier, duplication).
// Rangée sous le nom '@<version>' : aucun nom de version réel ne contient '@'
// (sanitizeUser), donc la rotation par version ne la touche jamais.
function epinglerState(PDO $pdo, string $user, string $jsonData): void {
  $pdo->prepare('INSERT INTO pc_state_backups (nom_utilisateur, json_data) VALUES (?, ?)')
      ->execute([mb_substr('@' . $user, 0, 30, 'UTF-8'), $jsonData]);
}

function backupState(PDO $pdo, string $user, string $jsonData, bool $force = false): void {
  if (!$force) {
    $stmt = $pdo->prepare('SELECT saved_at > (NOW() - INTERVAL ' . BACKUP_INTERVALLE_MIN . ' MINUTE) AS recente
                             FROM pc_state_backups WHERE nom_utilisateur = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$user]);
    $derniere = $stmt->fetch();
    if ($derniere && (int)$derniere['recente'] === 1) return;
  }
  $pdo->prepare('INSERT INTO pc_state_backups (nom_utilisateur, json_data) VALUES (?, ?)')
      ->execute([$user, $jsonData]);
  // Rotation PAR UTILISATEUR, sans purger celles des autres.
  $stmt = $pdo->prepare(
    'SELECT id, DATE(saved_at) AS jour, saved_at >= (NOW() - INTERVAL ' . BACKUP_JOURS . ' DAY) AS recent
       FROM pc_state_backups WHERE nom_utilisateur = ? ORDER BY id DESC LIMIT 5000'
  );
  $stmt->execute([$user]);
  $rows = $stmt->fetchAll();
  $joursVus = [];
  $toDelete = [];
  foreach ($rows as $i => $r) {
    if ($i < BACKUP_RECENTES) { $joursVus[$r['jour']] = true; continue; }
    // Au-delà : la plus récente de chaque jour, sur BACKUP_JOURS jours.
    if ((int)$r['recent'] === 1 && !isset($joursVus[$r['jour']])) { $joursVus[$r['jour']] = true; continue; }
    $toDelete[] = $r['id'];
  }
  if ($toDelete) {
    $placeholders = implode(',', array_fill(0, count($toDelete), '?'));
    $pdo->prepare("DELETE FROM pc_state_backups WHERE id IN ($placeholders)")->execute($toDelete);
  }
}

// Contenu métier d'un état, hors journal des envois et date de modification :
// deux corps qui ne diffèrent que par ces champs représentent la même version.
function contenuMetier(string $json): ?string {
  $d = json_decode($json);
  if (!is_object($d)) return null;
  unset($d->journalEnvois, $d->lastModified);
  return json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

// Duplication : le JSON copié garde le journal des envois de la DESTINATION (fusionné),
// sinon des envois déjà arrivés sur la destination ne seraient plus reconnus par les clients.
function fusionnerJournal(string $jsonSource, ?string $jsonDest): string {
  if ($jsonDest === null) return $jsonSource;
  $src = json_decode($jsonSource);
  $dst = json_decode($jsonDest);
  if (!is_object($src) || !is_object($dst)) return $jsonSource;
  $j = array_merge((array)($dst->journalEnvois ?? []), (array)($src->journalEnvois ?? []));
  $src->journalEnvois = array_slice(array_values(array_unique($j)), -2000);
  return json_encode($src, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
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
  if ($src === null || nomEnCollision($src, $from)) { http_response_code(404); echo json_encode(['error' => 'Source not found']); exit; }
  $pdo->beginTransaction();
  try {
    $dst = fetchState($pdo, $to, true);
    if (nomEnCollision($dst, $to)) { $pdo->rollBack(); refuserCollision($dst); }
    if ($dst !== null && $dst['rev'] !== $src['rev']) {
      backupState($pdo, $to, $dst['json_data'], true);
      epinglerState($pdo, $to, $dst['json_data']);
    }
    $copie = fusionnerJournal($src['json_data'], $dst['json_data'] ?? null);
    upsertState($pdo, $to, $copie, $copie === $src['json_data'] ? $src['rev'] : md5($copie));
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
  if (nomEnCollision($state, $user)) refuserCollision($state);
  if ($state === null) { header('X-State-Rev: '); echo 'null'; exit; }
  header('X-State-Rev: ' . $state['rev']);
  // Heure d'enregistrement (le dialogue de choix compare à l'heure de la copie locale)
  header('X-State-Updated: ' . date('c', (int)$state['ts']));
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
  // (X-Base-Rev ; 'none' = version pas encore créée). Si l'état a changé
  // entre-temps → 409, on n'écrase pas. Sans en-tête → 428 : c'était le chemin
  // des écritures « aveugles » (ancien client, chargement initial raté, en-tête
  // vide supprimé en route) qui pouvaient écraser une version plus récente.
  $baseRev = $_SERVER['HTTP_X_BASE_REV'] ?? null;
  if ($baseRev === null) {
    http_response_code(428);
    echo json_encode(['error' => 'X-Base-Rev requis (rechargez la page)']);
    exit;
  }
  if ($baseRev === 'none') $baseRev = '';
  $rev = md5($body);
  // Lecture verrouillée (FOR UPDATE) dans la transaction : deux sessions qui
  // sauvegardent en même temps ne peuvent plus passer toutes les deux le contrôle.
  $pdo->beginTransaction();
  try {
    $existing = fetchState($pdo, $user, true);
    if (nomEnCollision($existing, $user)) { $pdo->rollBack(); refuserCollision($existing); }
    $curRev = $existing !== null ? $existing['rev'] : '';
    if ($existing !== null && ($curRev === $rev || contenuMetier($existing['json_data']) === contenuMetier($body))) {
      // Contenu identique à la version enregistrée (au journal des envois et à la date
      // près : réponse perdue puis nouvel essai, changement de version sans modification) :
      // rien à écrire, pas de sauvegarde en double, et pas de faux conflit.
      $pdo->commit();
      echo json_encode(['ok' => true, 'savedAt' => date('c'), 'rev' => $curRev, 'unchanged' => true]);
      exit;
    }
    if ($baseRev !== $curRev) {
      $pdo->rollBack();
      http_response_code(409);
      echo json_encode(['error' => 'Conflict', 'rev' => $curRev]);
      exit;
    }
    if ($existing !== null) {
      // X-Remplace-Version : le client remplace délibérément la version serveur
      // (copie locale choisie après un conflit, import de fichier) → épinglée.
      $remplacement = ($_SERVER['HTTP_X_REMPLACE_VERSION'] ?? '') === '1';
      backupState($pdo, $user, $existing['json_data'], $remplacement);
      if ($remplacement) epinglerState($pdo, $user, $existing['json_data']);
    }
    upsertState($pdo, $user, $body, $rev);
    $pdo->commit();
  } catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500); echo json_encode(['error' => 'Write error']); exit;
  }
  echo json_encode(['ok' => true, 'savedAt' => date('c'), 'rev' => $rev]);

} else {
  http_response_code(405); echo json_encode(['error' => 'Method not allowed']);
}
