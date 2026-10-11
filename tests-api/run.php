<?php
declare(strict_types=1);

/**
 * Point d'entrée de la suite de tests boîte noire de api/state.php. Lancé
 * par tests-api/run.sh. N'inclut AUCUN fichier de api/ : tous les scénarios
 * passent par de vraies requêtes HTTP (tests-api/lib/ApiClient.php).
 */

$root = __DIR__;
require_once $root . '/lib/assert.php';
require_once $root . '/lib/runner.php';
require_once $root . '/lib/ApiClient.php';

// Constantes DB_HOST/DB_PORT/DB_NAME/DB_USER/DB_PASS/DB_CHARSET, nécessaires à
// tests-api/lib/helpers.php (test_db()) : ce process CLI est distinct de celui
// de tests-api/bootstrap/setup_test_db.php, donc rien ne les a encore définies
// ici. Même résolution de chemin que api/lib/db.php.
require_once (getenv('CONTRAT_RURAL_DB_CONFIG_PATH') ?: ($root . '/config.test.php'));
require_once $root . '/lib/helpers.php';

$baseUrl = getenv('CONTRAT_RURAL_TEST_BASE_URL') ?: 'http://127.0.0.1:8098/apps/contrat_rural';

// Client connecté (compte 1, jeton CSRF valide) — voir tests-api/stubs/.
function api(): ApiClient {
    global $baseUrl;
    return new ApiClient($baseUrl);
}

$caseFiles = glob($root . '/cases/*.php');
sort($caseFiles);

if (empty($caseFiles)) {
    fwrite(STDERR, "Aucun fichier de test trouvé dans " . $root . "/cases/*.php — vérifier le chemin ou le checkout.\n");
    exit(1);
}

foreach ($caseFiles as $file) {
    $GLOBALS['__test_current_file'] = basename($file);
    fwrite(STDOUT, "\n== " . basename($file) . " ==\n");
    require $file;
}

$results = $GLOBALS['__test_results'];
$total = count($results);
$failed = array_values(array_filter($results, fn($r) => !$r['ok']));
$passed = $total - count($failed);

fwrite(STDOUT, "\n---\n$passed/$total tests réussis\n");

if ($failed) {
    fwrite(STDOUT, count($failed) . " échec(s) :\n");
    foreach ($failed as $f) {
        fwrite(STDOUT, " - [{$f['file']}] {$f['description']} : {$f['error']}\n");
    }
    exit(1);
}

exit(0);
