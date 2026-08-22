<?php
/**
 * Bootstrap PDO — lit les identifiants depuis config/db_config.php (jamais commité).
 * Base partagée avec registre_vulnerables (même compte MySQL) — voir
 * docs/superpowers/specs/2026-08-22-migration-mysql-state-design.md.
 *
 * Tests automatisés : si CONTRAT_RURAL_DB_CONFIG_PATH est définie, elle pointe
 * vers un fichier de configuration de test (tests-api/config.test.php, committable,
 * identifiants de test locaux/CI uniquement) au lieu de config/db_config.php. En
 * production, cette variable n'est jamais définie : comportement inchangé.
 */

$__contratRuralDbConfigPath = getenv('CONTRAT_RURAL_DB_CONFIG_PATH');
require_once ($__contratRuralDbConfigPath !== false && $__contratRuralDbConfigPath !== '')
    ? $__contratRuralDbConfigPath
    : __DIR__ . '/../../config/db_config.php';

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $dsn = 'mysql:host=' . DB_HOST
         . (defined('DB_PORT') && DB_PORT ? ';port=' . DB_PORT : '')
         . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}
