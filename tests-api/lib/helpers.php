<?php
declare(strict_types=1);

/**
 * Connexion directe à la base de test (hors HTTP), utilisée UNIQUEMENT pour
 * lire un détail invisible du contrat HTTP de api/state.php (le nombre de
 * lignes de sauvegarde — il n'existe aucune action qui l'expose). Jamais
 * utilisée pour écrire des données de test : toute écriture passe par
 * ApiClient, cf. contrainte boîte noire du reste de la suite.
 */
function test_db(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $dsn = 'mysql:host=' . DB_HOST
         . (defined('DB_PORT') && DB_PORT ? ';port=' . DB_PORT : '')
         . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    return $pdo;
}

function backups_count_for_user(string $user): int {
    $stmt = test_db()->prepare('SELECT COUNT(*) c FROM pc_state_backups WHERE nom_utilisateur = ?');
    $stmt->execute([$user]);
    return (int)$stmt->fetch()['c'];
}
