<?php
/**
 * Paramètres communs à toutes les versions et à tous les comptes (table pc_parametres).
 * Aujourd'hui : le taux du FCTVA (fraction : 0.16404 = 16,404 %).
 *
 * GET  → {taux_fctva, modifie_le, modifie_par} ; taux_fctva = null tant que personne ne
 *        l'a modifié : chaque version garde alors le taux enregistré avec elle.
 * POST {taux_fctva: nombre entre 0 et 1} → mêmes champs, après enregistrement.
 */
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/../../portail/api/lib/auth.php';
bootSession();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$compte = requireLogin();
verifierCsrfToken();

const CLE_TAUX_FCTVA = 'taux_fctva';

function lireTauxFctva(PDO $pdo): array {
  $stmt = $pdo->prepare('SELECT valeur, modifie_par, UNIX_TIMESTAMP(modifie_le) AS ts FROM pc_parametres WHERE cle = ?');
  $stmt->execute([CLE_TAUX_FCTVA]);
  $row = $stmt->fetch();
  return [
    'taux_fctva'  => $row ? (float)$row['valeur'] : null,
    'modifie_le'  => $row ? date('c', (int)$row['ts']) : null,
    'modifie_par' => $row ? $row['modifie_par'] : null,
  ];
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
  respond(['error' => 'Method not allowed'], 405);
}

try {
  if ($method === 'POST') {
    $d = json_decode((string)file_get_contents('php://input'), true);
    $taux = is_array($d) ? ($d[CLE_TAUX_FCTVA] ?? null) : null;
    if ((!is_int($taux) && !is_float($taux)) || $taux < 0 || $taux > 1) {
      respond(['error' => 'taux_fctva doit être un nombre entre 0 et 1'], 400);
    }
    db()->prepare(
      'INSERT INTO pc_parametres (cle, valeur, modifie_par, modifie_le) VALUES (?, ?, ?, NOW())
       ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), modifie_par = VALUES(modifie_par), modifie_le = VALUES(modifie_le)'
    )->execute([CLE_TAUX_FCTVA, number_format($taux, 8, '.', ''), $compte['identifiant'] ?? null]);
  }
  respond(lireTauxFctva(db()));
} catch (PDOException $e) {
  // 42S02 : table pas encore créée (docs/schema.sql). La lecture reste sans effet sur l'app.
  if ($e->getCode() === '42S02') {
    if ($method === 'GET') respond(['taux_fctva' => null, 'modifie_le' => null, 'modifie_par' => null]);
    respond(['error' => 'Table pc_parametres absente : voir docs/schema.sql'], 503);
  }
  error_log('contrat_rural parametres.php : ' . $e->getMessage());
  respond(['error' => 'Erreur de base de données'], 500);
}
