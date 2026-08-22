<?php
/**
 * Configuration de test — COMMITTABLE. Identifiants de base de test locale/CI
 * uniquement, jamais un secret réel. Chargée seulement quand
 * CONTRAT_RURAL_DB_CONFIG_PATH pointe explicitement ici (voir api/lib/db.php
 * et tests-api/run.sh) — jamais en production.
 *
 * Port 3308 choisi volontairement différent de celui de la suite de tests de
 * registre-vulnerables (3307), pour pouvoir lancer les deux suites en même
 * temps sur la même machine sans collision docker.
 */

define('DB_HOST',    getenv('CONTRAT_RURAL_TEST_DB_HOST') ?: '127.0.0.1');
define('DB_PORT',    getenv('CONTRAT_RURAL_TEST_DB_PORT') ?: '3308');
define('DB_NAME',    getenv('CONTRAT_RURAL_TEST_DB_NAME') ?: 'contrat_rural_test');
define('DB_USER',    getenv('CONTRAT_RURAL_TEST_DB_USER') ?: 'contrat_rural_test');
define('DB_PASS',    getenv('CONTRAT_RURAL_TEST_DB_PASS') ?: 'contrat_rural_test_pw');
define('DB_CHARSET', 'utf8mb4');

// Non utilisé par la suite de tests HTTP (le token d'authentification de
// state.php est TEST_TOKEN dans tests-api/run.php, pas MIGRATE_TOKEN) —
// défini uniquement pour que ce fichier reste un gabarit complet, au même
// titre que config/db_config.sample.php.
define('MIGRATE_TOKEN', 'test-only-token-never-used');
