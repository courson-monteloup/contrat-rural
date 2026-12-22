<?php
declare(strict_types=1);

/**
 * Initialise une base de test vierge pour l'API state.php : (ré)applique
 * docs/schema.sql (tables pc_state / pc_state_backups / pc_parametres). Aucun seed de
 * données : l'authentification portail est simulée par un stub
 * (tests-api/stubs/portail/api/lib/auth.php), pas un compte en base.
 *
 * Usage : CONTRAT_RURAL_DB_CONFIG_PATH=tests-api/config.test.php php tests-api/bootstrap/setup_test_db.php
 * (tests-api/run.sh positionne les variables d'environnement nécessaires).
 */

$root = dirname(__DIR__, 2);

$configPath = getenv('CONTRAT_RURAL_DB_CONFIG_PATH') ?: ($root . '/tests-api/config.test.php');
require_once $configPath;

$dsn = 'mysql:host=' . DB_HOST
     . (defined('DB_PORT') && DB_PORT ? ';port=' . DB_PORT : '')
     . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

$pdo = null;
$lastError = null;
for ($i = 0; $i < 30; $i++) {
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        break;
    } catch (PDOException $e) {
        $lastError = $e;
        usleep(500_000);
    }
}
if ($pdo === null) {
    fwrite(STDERR, "Impossible de se connecter à la base de test ($dsn) : " . $lastError->getMessage() . "\n");
    exit(1);
}

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['pc_state_backups', 'pc_state', 'pc_parametres'] as $table) {
    $pdo->exec("DROP TABLE IF EXISTS `$table`");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$schemaFile = $root . '/docs/schema.sql';
if (!file_exists($schemaFile)) {
    fwrite(STDERR, "docs/schema.sql introuvable ($schemaFile)\n");
    exit(1);
}
$sql = file_get_contents($schemaFile);
$sansCommentaires = preg_replace('/^--.*$/m', '', $sql);
$statements = array_filter(array_map('trim', explode(';', $sansCommentaires)));

$tablesCreees = [];
foreach ($statements as $stmt) {
    if ($stmt === '' || stripos($stmt, 'SET NAMES') === 0) {
        continue;
    }
    $pdo->exec($stmt);
    if (preg_match('/CREATE TABLE IF NOT EXISTS (\w+)/i', $stmt, $m)) {
        $tablesCreees[] = $m[1];
    }
}

fwrite(STDOUT, "Base de test initialisée : tables [" . implode(', ', $tablesCreees) . "].\n");
