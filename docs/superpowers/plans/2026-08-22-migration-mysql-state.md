# Migration du stockage state.php vers MySQL — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace `api/state.php`'s per-user JSON file storage (`data/state_<user>.json`) with MySQL tables (`pc_state`, `pc_state_backups`) in the database shared with `registre_vulnerables`, without changing anything the frontend (`contrat_rural.html`) observes.

**Architecture:** The JSON blob is stored as-is in a `pc_state` row per user (no relational normalization). `api/state.php` keeps its exact external contract (routes, headers, error codes) but reads/writes via PDO instead of the filesystem. A one-shot script migrates the real production files into the new tables, guarded by a transaction that verifies byte-identical import before committing.

**Tech Stack:** PHP 8.2, PDO/MySQL (MariaDB in prod via OVH), Docker (MariaDB 11 for local/CI tests), plain-PHP black-box HTTP test harness (curl), GitHub Actions.

**Spec:** `docs/superpowers/specs/2026-08-22-migration-mysql-state-design.md`

## Global Constraints

- External contract of `api/state.php` must stay byte-identical: same actions (`list`, `copy`, GET, POST), same headers (`X-Token`, `X-Base-Rev`, `X-State-Rev`), same status codes, same JSON error shapes, same 500000-byte payload cap.
- `contrat_rural.html` (the JS client) is never modified by this plan.
- `api/upload.php`, `api/delete_file.php`, and the `uploads/` directory are out of scope — untouched.
- `SECRET_TOKEN` stays hardcoded in `api/state.php` exactly as today — its mechanism is not changed by this migration.
- Database account is **fully shared** with `registre_vulnerables` (same MySQL user/password) — an explicit, documented override of that project's original "isolated database" decision, approved by the project owner because the same municipal agents access both apps.
- All new tables are prefixed `pc_` (projets_courson): `pc_state`, `pc_state_backups`.
- Production files `data/state*.json` and `data/backups/*.json` on the OVH server must never be deleted by this work. A verified pre-migration copy already exists locally at `<projet>/backups/contrat_rural_pre_migration_2026-08-22/` (byte-size-verified against the server on 2026-08-22) — this plan does not repeat that backup, only relies on it as the safety net before Task 7's production cutover.
- The 2026-08-31 CoR1 deposit deadline is explicitly not a scheduling constraint for this work (per the project owner).
- Repo: `<projet>/repos/contrat-rural` (git remote `github.com/courson-monteloup/contrat-rural`, **never made public** — see project memory).

---

## Task 1: Schema + DB config scaffolding

**Files:**
- Create: `docs/schema.sql`
- Create: `config/db_config.sample.php`
- Create: `config/.htaccess`
- Create: `api/lib/db.php`
- Modify: `.gitignore`

**Interfaces:**
- Produces: `db(): PDO` (function in `api/lib/db.php`) — lazy singleton PDO connection, reads `DB_HOST`/`DB_PORT`/`DB_NAME`/`DB_USER`/`DB_PASS`/`DB_CHARSET` constants from whichever config file was `require_once`'d (production: `config/db_config.php`; tests: path from `CONTRAT_RURAL_DB_CONFIG_PATH` env var). Later tasks call `db()` to get a connected `PDO` with `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES=false`.
- Produces: table `pc_state(id, nom_utilisateur VARCHAR(30), json_data LONGTEXT, rev CHAR(32), updated_at DATETIME)` with `UNIQUE KEY uq_pc_state_user (nom_utilisateur)`.
- Produces: table `pc_state_backups(id, nom_utilisateur VARCHAR(30), json_data LONGTEXT, saved_at DATETIME)`.

- [ ] **Step 1: Write `docs/schema.sql`**

```sql
-- Stockage MySQL de l'état de contrat_rural (remplace data/state_<user>.json)
-- Base partagée avec registre_vulnerables — tables préfixées pc_ (projets_courson),
-- voir docs/superpowers/specs/2026-08-22-migration-mysql-state-design.md.
-- À rejouer une seule fois via setup/migrate_state_to_db.php (idempotent, IF NOT EXISTS).

SET NAMES utf8mb4;

-- nom_utilisateur = '' représente l'état "Partagé" (équivalent de l'ancien data/state.json
-- sans suffixe). Un seul état par utilisateur (contrainte UNIQUE), écrasé sur chaque
-- écriture — les versions précédentes vont dans pc_state_backups.
CREATE TABLE IF NOT EXISTS pc_state (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom_utilisateur VARCHAR(30) NOT NULL,
  json_data      LONGTEXT NOT NULL,
  rev            CHAR(32) NOT NULL,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pc_state_user (nom_utilisateur)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rotation PAR UTILISATEUR : au plus 10 lignes par nom_utilisateur, purgées par
-- api/state.php après chaque insertion (voir fonction backupState). Jamais de
-- purge croisée entre utilisateurs différents (même comportement que l'ancien
-- data/backups/ basé sur glob() par nom de fichier).
CREATE TABLE IF NOT EXISTS pc_state_backups (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom_utilisateur VARCHAR(30) NOT NULL,
  json_data       LONGTEXT NOT NULL,
  saved_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pc_state_backups_user_saved (nom_utilisateur, saved_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

- [ ] **Step 2: Write `config/db_config.sample.php`**

```php
<?php
/**
 * Gabarit committé — AUCUN secret réel ici.
 *
 * Copier en db_config.php (jamais commité, voir .gitignore), remplir les
 * vraies valeurs — IDENTIQUES à celles de repos/registre-vulnerables/config/db_config.php,
 * cette base est partagée entre les deux applications (même compte MySQL, décision
 * documentée dans docs/superpowers/specs/2026-08-22-migration-mysql-state-design.md) —
 * puis uploader en SFTP dans ce même dossier sur le serveur. db_config.php est protégé
 * en plus par .htaccess (Require all denied) en défense en profondeur.
 */

define('DB_HOST',    'localhost');
define('DB_NAME',    'A_REMPLIR');
define('DB_USER',    'A_REMPLIR');
define('DB_PASS',    'A_REMPLIR');
define('DB_CHARSET', 'utf8mb4');

// Token du script de migration one-shot (setup/migrate_state_to_db.php) — généré
// une fois localement avec `openssl rand -hex 32`. Transmis en POST (jamais en
// query string). Le dossier setup/ doit être supprimé du serveur juste après usage.
define('MIGRATE_TOKEN', 'A_REMPLIR');
```

- [ ] **Step 3: Write `config/.htaccess`**

```apache
Order Deny,Allow
Deny from all

<IfModule mod_authz_core.c>
  Require all denied
</IfModule>
```

- [ ] **Step 4: Add `config/db_config.php` to `.gitignore`**

Read the current `.gitignore` first, then add this line near the top (it already has a `# User state files` section — add a new section above or below it):

```
# Secrets de configuration (jamais commités)
config/db_config.php
```

- [ ] **Step 5: Write `api/lib/db.php`**

```php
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
```

- [ ] **Step 6: Syntax-check the new PHP file**

Run: `php -l api/lib/db.php`
Expected: `No syntax errors detected in api/lib/db.php`

- [ ] **Step 7: Commit**

```bash
git add docs/schema.sql config/db_config.sample.php config/.htaccess api/lib/db.php .gitignore
git commit -m "Add MySQL schema and DB connector for state.php migration"
```

---

## Task 2: Test harness walking skeleton

**Files:**
- Create: `tests-api/lib/assert.php`
- Create: `tests-api/lib/runner.php`
- Create: `tests-api/lib/ApiClient.php`
- Create: `tests-api/config.test.php`
- Create: `tests-api/bootstrap/setup_test_db.php`
- Create: `tests-api/run.php`
- Create: `tests-api/run.sh`

**Interfaces:**
- Consumes: `docs/schema.sql` (Task 1) — applied by `bootstrap/setup_test_db.php`.
- Produces: `ApiClient` class with `getState(string $user)`, `postState(string $user, string $rawBody, ?string $baseRev = null)`, `list()`, `copy(string $from, string $to)` — each returns `['status' => int, 'headers' => array<string,string> (lowercase keys), 'raw' => string, 'json' => ?array]`.
- Produces: `t(string $description, callable $fn): void` and `unique_marker(string $prefix = 'test'): string` (global functions, from `runner.php`).
- Produces: `assert_true`, `assert_false`, `assert_eq`, `assert_status`, `assert_has_key` (global functions, from `assert.php`).
- Produces: `api(): ApiClient` (global function in `run.php`, used by every test case file) and constant `TEST_TOKEN`.
- Produces: shell entry point `tests-api/run.sh` — spins up a throwaway MariaDB (docker), applies the schema, starts `php -S`, runs `run.php` over real HTTP, tears everything down.

This task deliberately has **zero test cases** in `tests-api/cases/` yet — the deliverable is that the whole pipeline (docker → schema → PHP server → HTTP round trip → report) runs cleanly end-to-end before any assertions are added, so failures in later tasks are attributable to the tests themselves, not the plumbing.

- [ ] **Step 1: Write `tests-api/lib/assert.php`**

```php
<?php
declare(strict_types=1);

/**
 * Helpers d'assertion minimalistes pour le runner de tests boîte noire.
 * Chaque échec lève une exception, capturée et rapportée par tests-api/run.php.
 */

final class AssertionFailed extends RuntimeException {}

function assert_true(bool $cond, string $msg = 'Attendu vrai'): void {
    if (!$cond) {
        throw new AssertionFailed($msg);
    }
}

function assert_false(bool $cond, string $msg = 'Attendu faux'): void {
    assert_true(!$cond, $msg);
}

function assert_eq($expected, $actual, string $msg = ''): void {
    if ($expected !== $actual) {
        $prefix = $msg !== '' ? $msg . ' — ' : '';
        throw new AssertionFailed(
            $prefix . 'attendu=' . var_export($expected, true) . ' obtenu=' . var_export($actual, true)
        );
    }
}

function assert_status(array $resp, int $expected, string $msg = ''): void {
    $prefix = $msg !== '' ? $msg . ' — ' : '';
    assert_eq($expected, $resp['status'], $prefix . 'statut HTTP inattendu (corps reçu: ' . $resp['raw'] . ')');
}

function assert_has_key(array $arr, string $key, string $msg = ''): void {
    $prefix = $msg !== '' ? $msg . ' — ' : '';
    assert_true(array_key_exists($key, $arr), $prefix . "clé '$key' absente de " . json_encode($arr, JSON_UNESCAPED_UNICODE));
}
```

- [ ] **Step 2: Write `tests-api/lib/runner.php`**

```php
<?php
declare(strict_types=1);

/**
 * Micro-runner : chaque fichier de tests-api/cases/*.php appelle t('description', fn)
 * pour chaque scénario. t() exécute immédiatement, capture les échecs
 * (assertions ou exceptions inattendues) et continue avec le scénario suivant.
 */

$GLOBALS['__test_results'] = [];
$GLOBALS['__test_current_file'] = '';

function t(string $description, callable $fn): void {
    $file = $GLOBALS['__test_current_file'];
    try {
        $fn();
        $GLOBALS['__test_results'][] = ['ok' => true, 'file' => $file, 'description' => $description];
        fwrite(STDOUT, "  OK    $description\n");
    } catch (Throwable $e) {
        $GLOBALS['__test_results'][] = [
            'ok' => false,
            'file' => $file,
            'description' => $description,
            'error' => $e->getMessage(),
        ];
        fwrite(STDOUT, "  FAIL  $description\n        " . $e->getMessage() . "\n");
    }
}

/** Chaîne aléatoire courte pour garantir l'unicité des données créées par les tests. */
function unique_marker(string $prefix = 'test'): string {
    return $prefix . '_' . bin2hex(random_bytes(6));
}
```

- [ ] **Step 3: Write `tests-api/lib/ApiClient.php`**

```php
<?php
declare(strict_types=1);

/**
 * Client HTTP minimaliste pour la suite de tests boîte noire de api/state.php.
 * Ne connaît RIEN de l'implémentation interne : uniquement le contrat HTTP
 * (query string, header X-Token, header X-Base-Rev, header X-State-Rev en retour).
 */
final class ApiClient {
    private string $baseUrl;
    private string $token;

    public function __construct(string $baseUrl, string $token) {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->token = $token;
    }

    public function getState(string $user): array {
        return $this->request('GET', ['user' => $user], null);
    }

    public function postState(string $user, string $rawBody, ?string $baseRev = null): array {
        $headers = [];
        if ($baseRev !== null) {
            $headers[] = 'X-Base-Rev: ' . $baseRev;
        }
        return $this->request('POST', ['user' => $user], $rawBody, $headers);
    }

    public function list(): array {
        return $this->request('GET', ['action' => 'list'], null);
    }

    public function copy(string $from, string $to): array {
        return $this->request('POST', ['action' => 'copy', 'from' => $from, 'to' => $to], '');
    }

    private function request(string $method, array $query, ?string $rawBody, array $extraHeaders = []): array {
        $url = $this->baseUrl . '/api/state.php?' . http_build_query($query);
        $headers = array_merge(['X-Token: ' . $this->token], $extraHeaders);

        $responseHeaders = [];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HEADERFUNCTION => function ($curl, $headerLine) use (&$responseHeaders) {
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return strlen($headerLine);
            },
        ]);
        if ($rawBody !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $rawBody);
        }

        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            throw new RuntimeException("Requête HTTP échouée ($method $url): $err");
        }
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

        $decoded = json_decode($raw, true);
        return [
            'status'  => $status,
            'headers' => $responseHeaders,
            'raw'     => $raw,
            'json'    => is_array($decoded) ? $decoded : null,
        ];
    }
}
```

- [ ] **Step 4: Write `tests-api/config.test.php`**

```php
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
```

- [ ] **Step 5: Write `tests-api/bootstrap/setup_test_db.php`**

```php
<?php
declare(strict_types=1);

/**
 * Initialise une base de test vierge pour l'API state.php : (ré)applique
 * docs/schema.sql (tables pc_state / pc_state_backups). Aucun seed de
 * données : l'authentification de state.php est un simple token statique
 * (TEST_TOKEN, défini dans tests-api/run.php), pas un compte en base.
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
foreach (['pc_state_backups', 'pc_state'] as $table) {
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
```

- [ ] **Step 6: Write `tests-api/run.php`**

```php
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

// Valeur identique à SECRET_TOKEN dans api/state.php. Ce token est déjà
// public (visible en clair dans contrat_rural.html côté client — voir la
// mémoire de sécurité du projet) : le dupliquer ici n'introduit aucune fuite
// supplémentaire.
define('TEST_TOKEN', 'ANCIEN_TOKEN_RETIRE');

$baseUrl = getenv('CONTRAT_RURAL_TEST_BASE_URL') ?: 'http://127.0.0.1:8098';

function api(): ApiClient {
    global $baseUrl;
    return new ApiClient($baseUrl, TEST_TOKEN);
}

$caseFiles = glob($root . '/cases/*.php');
sort($caseFiles);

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
```

Note: unlike registre-vulnerables' `run.php`, this does **not** exit(1) when `tests-api/cases/` is empty — this task intentionally has zero case files, and `0/0 tests réussis` with exit code 0 is the expected walking-skeleton result.

- [ ] **Step 7: Write `tests-api/run.sh`**

```bash
#!/usr/bin/env bash
#
# Lance la suite de tests boîte noire de api/state.php de bout en bout :
#   1. démarre une base MariaDB de test jetable (docker), sauf si
#      CONTRAT_RURAL_TEST_SKIP_DB_CONTAINER=1 (CI : le service container est déjà là) ;
#   2. applique docs/schema.sql (tables pc_state / pc_state_backups) ;
#   3. démarre `php -S` sur le repo, pointé vers cette base de test ;
#   4. exécute tests-api/run.php via de vraies requêtes HTTP ;
#   5. arrête le serveur PHP et le conteneur (sauf s'il était externe).

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

DB_HOST="${CONTRAT_RURAL_TEST_DB_HOST:-127.0.0.1}"
DB_PORT="${CONTRAT_RURAL_TEST_DB_PORT:-3308}"
DB_NAME="${CONTRAT_RURAL_TEST_DB_NAME:-contrat_rural_test}"
DB_USER="${CONTRAT_RURAL_TEST_DB_USER:-contrat_rural_test}"
DB_PASS="${CONTRAT_RURAL_TEST_DB_PASS:-contrat_rural_test_pw}"
APP_PORT="${CONTRAT_RURAL_TEST_APP_PORT:-8098}"
SKIP_DB_CONTAINER="${CONTRAT_RURAL_TEST_SKIP_DB_CONTAINER:-0}"
CONTAINER_NAME="contrat-rural-test-db"
ROOT_PW="rootpw-local-test-only"

export CONTRAT_RURAL_TEST_DB_HOST="$DB_HOST"
export CONTRAT_RURAL_TEST_DB_PORT="$DB_PORT"
export CONTRAT_RURAL_TEST_DB_NAME="$DB_NAME"
export CONTRAT_RURAL_TEST_DB_USER="$DB_USER"
export CONTRAT_RURAL_TEST_DB_PASS="$DB_PASS"
export CONTRAT_RURAL_DB_CONFIG_PATH="$ROOT/tests-api/config.test.php"

PHP_PID=""

cleanup() {
    if [[ -n "$PHP_PID" ]] && kill -0 "$PHP_PID" 2>/dev/null; then
        kill "$PHP_PID" 2>/dev/null || true
        wait "$PHP_PID" 2>/dev/null || true
    fi
    if [[ "$SKIP_DB_CONTAINER" != "1" ]]; then
        docker rm -f "$CONTAINER_NAME" >/dev/null 2>&1 || true
    fi
}
trap cleanup EXIT

wait_for_db() {
    echo "Attente de la base MySQL/MariaDB de test ($DB_HOST:$DB_PORT)..."
    for _ in $(seq 1 60); do
        if php -r '
            $h = getenv("CONTRAT_RURAL_TEST_DB_HOST");
            $p = getenv("CONTRAT_RURAL_TEST_DB_PORT");
            $u = getenv("CONTRAT_RURAL_TEST_DB_USER");
            $pw = getenv("CONTRAT_RURAL_TEST_DB_PASS");
            try {
                new PDO("mysql:host=$h;port=$p", $u, $pw, [PDO::ATTR_TIMEOUT => 2]);
                exit(0);
            } catch (Throwable $e) {
                exit(1);
            }
        ' >/dev/null 2>&1; then
            echo "Base disponible."
            return 0
        fi
        sleep 1
    done
    echo "La base de test n'a pas répondu à temps." >&2
    return 1
}

if [[ "$SKIP_DB_CONTAINER" != "1" ]]; then
    if ! command -v docker >/dev/null 2>&1; then
        echo "docker introuvable. Soit installez docker, soit pointez la suite vers une base" >&2
        echo "MySQL/MariaDB déjà démarrée via CONTRAT_RURAL_TEST_SKIP_DB_CONTAINER=1 + les" >&2
        echo "variables CONTRAT_RURAL_TEST_DB_*." >&2
        exit 1
    fi
    echo "Démarrage d'un conteneur MariaDB de test jetable ($CONTAINER_NAME)..."
    docker rm -f "$CONTAINER_NAME" >/dev/null 2>&1 || true
    docker run -d --name "$CONTAINER_NAME" \
        -e MARIADB_DATABASE="$DB_NAME" \
        -e MARIADB_USER="$DB_USER" \
        -e MARIADB_PASSWORD="$DB_PASS" \
        -e MARIADB_ROOT_PASSWORD="$ROOT_PW" \
        -p "${DB_PORT}:3306" \
        mariadb:11 >/dev/null
fi

wait_for_db

echo "Application du schéma de test..."
php "$ROOT/tests-api/bootstrap/setup_test_db.php"

echo "Démarrage de php -S 127.0.0.1:${APP_PORT}..."
php -S "127.0.0.1:${APP_PORT}" -t "$ROOT" >"$ROOT/tests-api/.server.log" 2>&1 &
PHP_PID=$!

echo "Attente du serveur PHP..."
for _ in $(seq 1 30); do
    if curl -sf -o /dev/null -H "X-Token: ANCIEN_TOKEN_RETIRE" "http://127.0.0.1:${APP_PORT}/api/state.php?action=list"; then
        break
    fi
    sleep 0.5
done

echo "Exécution de la suite de tests..."
set +e
CONTRAT_RURAL_TEST_BASE_URL="http://127.0.0.1:${APP_PORT}" php "$ROOT/tests-api/run.php"
TEST_EXIT=$?
set -e

exit "$TEST_EXIT"
```

- [ ] **Step 8: Make it executable and run the walking skeleton**

Run:
```bash
chmod +x tests-api/run.sh
bash tests-api/run.sh
```
Expected: docker container starts, "Base de test initialisée : tables [pc_state, pc_state_backups]." is printed, the PHP server starts, the `action=list` curl probe succeeds against the **current, unmodified** `api/state.php` (still file-based at this point — it doesn't need the DB to answer `action=list`), and the run ends with `0/0 tests réussis` and exit code `0`.

- [ ] **Step 9: Commit**

```bash
git add tests-api/
git commit -m "Add black-box test harness skeleton for api/state.php"
```

---

## Task 3: Contract test suite — baseline against the current file-based implementation

**Files:**
- Create: `tests-api/lib/helpers.php`
- Create: `tests-api/cases/01_state_roundtrip_test.php`
- Create: `tests-api/cases/02_optimistic_locking_test.php`
- Create: `tests-api/cases/03_backups_rotation_test.php`
- Create: `tests-api/cases/04_list_copy_test.php`

**Interfaces:**
- Consumes: `ApiClient`, `t()`, `assert_*()`, `api()` (Task 2).
- Produces: `test_db(): PDO` and `backups_count_for_user(string $user): int` (in `tests-api/lib/helpers.php`) — a deliberate, scoped exception to pure black-box testing: `api/state.php` exposes no endpoint to inspect backup rows, so the backup-rotation assertions in Task 3 Step 3 read the test database directly (read-only, never write). Every other assertion in this suite goes exclusively through `ApiClient`.

This task writes tests against the **current, unmodified** `api/state.php` (still file-based). Most scenarios will pass immediately because the file-based implementation already honors this exact contract — that's expected: this is a characterization suite fixing the contract in place before Task 4 swaps the internals, not new-feature TDD. The backup-rotation scenarios in Step 3 are the exception: they read `pc_state_backups`, a table the file-based code never writes to, so they will show `0` backups regardless of how many writes happen — that assertion is trivially true today and only becomes a meaningful check once Task 4 rewires `api/state.php` to the database. This is called out explicitly so nobody mistakes today's green run for proof the DB path works.

- [ ] **Step 1: Write `tests-api/lib/helpers.php`**

```php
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
```

- [ ] **Step 2: Write `tests-api/cases/01_state_roundtrip_test.php`**

```php
<?php
declare(strict_types=1);

/**
 * GET/POST round-trip de base sur api/state.php : écriture puis relecture
 * identique, absence d'état pour un utilisateur inconnu, validations de
 * base, et rejet sans token.
 */

t('utilisateur inconnu → GET renvoie null et un X-State-Rev vide', function () {
    $c = api();
    $resp = $c->getState('inconnu_' . unique_marker());
    assert_status($resp, 200);
    assert_eq('null', trim($resp['raw']));
    assert_eq('', $resp['headers']['x-state-rev'] ?? 'ABSENT');
});

t('POST puis GET renvoie le même contenu et le même rev', function () {
    $user = unique_marker('roundtrip');
    $c = api();
    $body = json_encode(['items' => [['id' => 1]], 'parametres' => ['taux_tva_defaut' => 10]]);

    $post = $c->postState($user, $body);
    assert_status($post, 200);
    assert_true($post['json']['ok'] ?? false);
    $rev = $post['json']['rev'];
    assert_eq(md5($body), $rev);

    $get = $c->getState($user);
    assert_status($get, 200);
    assert_eq($body, $get['raw']);
    assert_eq($rev, $get['headers']['x-state-rev'] ?? null);
});

t('POST avec JSON invalide → 400', function () {
    $c = api();
    $resp = $c->postState(unique_marker(), '{not valid json');
    assert_status($resp, 400);
});

t('POST sans champ items/parametres → 400', function () {
    $c = api();
    $resp = $c->postState(unique_marker(), json_encode(['foo' => 'bar']));
    assert_status($resp, 400);
});

t('requête sans header X-Token correct → 401', function () {
    $baseUrl = getenv('CONTRAT_RURAL_TEST_BASE_URL') ?: 'http://127.0.0.1:8098';
    $c = new ApiClient($baseUrl, 'mauvais-token');
    $resp = $c->getState('peu-importe');
    assert_status($resp, 401);
});
```

- [ ] **Step 3: Write `tests-api/cases/02_optimistic_locking_test.php`**

```php
<?php
declare(strict_types=1);

/**
 * Verrouillage optimiste : le client renvoie X-Base-Rev, comparé au rev
 * courant avant d'accepter l'écriture.
 */

t('POST avec X-Base-Rev correspondant à l\'état courant est accepté', function () {
    $user = unique_marker('lock');
    $c = api();
    $body1 = json_encode(['items' => [], 'parametres' => []]);
    $first = $c->postState($user, $body1);
    assert_status($first, 200);

    $body2 = json_encode(['items' => [['id' => 2]], 'parametres' => []]);
    $second = $c->postState($user, $body2, $first['json']['rev']);
    assert_status($second, 200);
});

t('POST avec X-Base-Rev périmé → 409, écriture refusée', function () {
    $user = unique_marker('lock');
    $c = api();
    $body1 = json_encode(['items' => [], 'parametres' => []]);
    $c->postState($user, $body1);

    // Un autre agent écrit entre-temps.
    $bodyConcurrent = json_encode(['items' => [['id' => 'concurrent']], 'parametres' => []]);
    $c->postState($user, $bodyConcurrent);

    // Le premier client tente d'écrire avec l'ancien rev (périmé).
    $bodyStale = json_encode(['items' => [['id' => 'stale']], 'parametres' => []]);
    $resp = $c->postState($user, $bodyStale, md5($body1));
    assert_status($resp, 409);

    // L'état doit rester celui écrit entre-temps, pas $bodyStale.
    $get = $c->getState($user);
    assert_eq($bodyConcurrent, $get['raw']);
});

t('premier POST sur un utilisateur nouveau avec X-Base-Rev vide est accepté', function () {
    $user = unique_marker('lock_new');
    $c = api();
    $body = json_encode(['items' => [], 'parametres' => []]);
    $resp = $c->postState($user, $body, '');
    assert_status($resp, 200);
});
```

- [ ] **Step 4: Write `tests-api/cases/03_backups_rotation_test.php`**

```php
<?php
declare(strict_types=1);

/**
 * Une sauvegarde est créée avant chaque écrasement, avec une rotation qui ne
 * garde que les 10 dernières par utilisateur (aucune purge croisée entre
 * utilisateurs). Contre le code actuel basé fichiers, backups_count_for_user
 * renvoie toujours 0 (rien n'est jamais écrit dans pc_state_backups) : ces
 * deux scénarios ne deviennent des preuves utiles qu'après la Tâche 4.
 */

t('12 écritures successives laissent au plus 10 sauvegardes pour cet utilisateur', function () {
    $user = unique_marker('backup');
    $c = api();
    for ($i = 0; $i < 12; $i++) {
        $resp = $c->postState($user, json_encode(['items' => [['n' => $i]], 'parametres' => []]));
        assert_status($resp, 200, "écriture #$i");
    }
    $count = backups_count_for_user($user);
    assert_true($count <= 10, "attendu <= 10 sauvegardes, obtenu $count");
});

t('les sauvegardes d\'un utilisateur ne sont jamais purgées par les écritures d\'un autre', function () {
    $userA = unique_marker('backupA');
    $userB = unique_marker('backupB');
    $c = api();

    for ($i = 0; $i < 3; $i++) {
        $c->postState($userA, json_encode(['items' => [['n' => $i]], 'parametres' => []]));
    }
    $countABefore = backups_count_for_user($userA);

    for ($i = 0; $i < 12; $i++) {
        $c->postState($userB, json_encode(['items' => [['n' => $i]], 'parametres' => []]));
    }

    assert_eq($countABefore, backups_count_for_user($userA), 'les sauvegardes de A ne doivent pas bouger');
});
```

- [ ] **Step 5: Write `tests-api/cases/04_list_copy_test.php`**

```php
<?php
declare(strict_types=1);

/**
 * action=list (annuaire des états existants) et action=copy (duplication
 * d'un état vers un autre utilisateur, avec sauvegarde de la cible avant
 * écrasement).
 */

t('list contient les utilisateurs récemment écrits, triés par label', function () {
    $c = api();
    $userA = 'aaa_' . unique_marker();
    $userZ = 'zzz_' . unique_marker();
    $c->postState($userZ, json_encode(['items' => [], 'parametres' => []]));
    $c->postState($userA, json_encode(['items' => [], 'parametres' => []]));

    $resp = $c->list();
    assert_status($resp, 200);
    $labels = array_column($resp['json'], 'label');
    $posA = array_search($userA, $labels, true);
    $posZ = array_search($userZ, $labels, true);
    assert_true($posA !== false && $posZ !== false, 'les deux utilisateurs doivent apparaître dans list');
    assert_true($posA < $posZ, 'tri alphabétique par label attendu');
});

t('copy vers une cible inexistante crée son état, identique à la source', function () {
    $c = api();
    $from = unique_marker('copy_src');
    $to = unique_marker('copy_dst');
    $body = json_encode(['items' => [['id' => 'source']], 'parametres' => []]);
    $c->postState($from, $body);

    $resp = $c->copy($from, $to);
    assert_status($resp, 200);
    assert_true($resp['json']['ok'] ?? false);

    $get = $c->getState($to);
    assert_eq($body, $get['raw']);
});

t('copy vers une source inexistante → 404', function () {
    $c = api();
    $resp = $c->copy(unique_marker('n_existe_pas'), unique_marker('cible'));
    assert_status($resp, 404);
});

t('copy sauvegarde le contenu précédent de la cible avant écrasement', function () {
    $c = api();
    $from = unique_marker('copy_src2');
    $to = unique_marker('copy_dst2');
    $ancienContenuDst = json_encode(['items' => [['id' => 'ancien']], 'parametres' => []]);
    $c->postState($to, $ancienContenuDst);
    $countAvant = backups_count_for_user($to);

    $c->postState($from, json_encode(['items' => [['id' => 'nouveau']], 'parametres' => []]));
    $resp = $c->copy($from, $to);
    assert_status($resp, 200);

    assert_eq($countAvant + 1, backups_count_for_user($to), 'une sauvegarde de plus doit exister pour la cible');
});
```

- [ ] **Step 6: Run the suite against the current file-based `api/state.php`**

Run: `bash tests-api/run.sh`

Expected: every test passes (`N/N tests réussis`, exit code `0`). The two backup-count assertions in `03_backups_rotation_test.php` pass because `0 <= 10` and `0 === 0` — not because rotation works yet (it doesn't, against the file-based code). Everything else passes because the file-based implementation genuinely honors the contract these tests describe.

- [ ] **Step 7: Commit**

```bash
git add tests-api/lib/helpers.php tests-api/cases/
git commit -m "Add contract test suite for state.php, baselined against the file-based implementation"
```

---

## Task 4: Rewrite api/state.php to use MySQL

**Files:**
- Modify: `api/state.php` (full rewrite of the storage internals; header/auth/CORS/validation logic unchanged)

**Interfaces:**
- Consumes: `db(): PDO` (Task 1), `pc_state` / `pc_state_backups` tables (Task 1).
- Produces: no new interface — the HTTP contract this replaces is fully specified by Tasks 2-3's test suite.

- [ ] **Step 1: Replace the contents of `api/state.php`**

```php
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
  return substr($u, 0, 30);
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
  $rows = $pdo->query('SELECT nom_utilisateur, updated_at FROM pc_state')->fetchAll();
  $result = [];
  foreach ($rows as $row) {
    $user = $row['nom_utilisateur'];
    $result[] = [
      'user'         => $user,
      'label'        => $user !== '' ? $user : 'Partagé',
      'lastModified' => date('c', strtotime($row['updated_at'])),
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
```

- [ ] **Step 2: Re-run the full test suite against the rewritten, DB-backed `api/state.php`**

Run: `bash tests-api/run.sh`

Expected: `N/N tests réussis`, exit code `0` — the same pass count as Task 3's baseline. This time the two backup-rotation assertions in `03_backups_rotation_test.php` are genuinely exercising the database (`pc_state_backups` now actually receives rows), which is the real proof that the rewrite preserves behavior.

- [ ] **Step 3: Commit**

```bash
git add api/state.php
git commit -m "Migrate api/state.php storage from JSON files to MySQL (pc_state/pc_state_backups)"
```

---

## Task 5: One-shot production migration script

**Files:**
- Create: `setup/migrate_state_to_db.php`

**Interfaces:**
- Consumes: `config/db_config.php` (real production values, uploaded separately — see Task 7), `docs/schema.sql`, `db()` from `api/lib/db.php`.
- Produces: an HTTP endpoint (browser-facing, POST-protected by `MIGRATE_TOKEN`) that creates the tables (idempotent) and imports every `data/state*.json` file found on the server into `pc_state`, inside a single transaction that only commits if every imported row reads back byte-identical to its source file.

- [ ] **Step 1: Write `setup/migrate_state_to_db.php`**

```php
<?php
/**
 * migrate_state_to_db.php — migration one-shot des fichiers data/state*.json
 * vers la table pc_state. Ne touche PAS aux fichiers sources (aucune
 * suppression) : ils restent en place comme filet de secours, cf.
 * docs/superpowers/specs/2026-08-22-migration-mysql-state-design.md.
 *
 * N'importe PAS les anciennes sauvegardes (data/backups/) : hors périmètre,
 * la table pc_state_backups repart vierge et se remplira au fil des futures
 * écritures.
 *
 * Usage : ouvrir une fois dans le navigateur
 *   https://.../setup/migrate_state_to_db.php
 * → formulaire (token), soumis en POST pour ne jamais apparaître dans une URL.
 * Toute la migration s'exécute dans une transaction : soit tous les fichiers
 * sont importés et vérifiés identiques, soit rien n'est écrit.
 *
 * SUPPRIMER ce dossier setup/ du serveur juste après usage (même consigne
 * que setup/setup_registre.php dans registre-vulnerables).
 */

require_once __DIR__ . '/../config/db_config.php';
require_once __DIR__ . '/../api/lib/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"/><title>Migration state.php → MySQL</title></head>
    <body style="font-family:sans-serif;max-width:420px;margin:60px auto;">
      <h1>Migration des fichiers data/state*.json vers la base</h1>
      <p>Crée les tables (idempotent) et importe chaque fichier existant dans <code>pc_state</code>,
      en vérifiant que le contenu importé est identique au fichier source. Rien n'est supprimé.
      À utiliser une seule fois, puis supprimer ce dossier <code>setup/</code> du serveur.</p>
      <form method="POST">
        <p><label>Token de migration<br/><input type="password" name="token" style="width:100%;" required/></label></p>
        <button type="submit">Lancer la migration</button>
      </form>
    </body></html>
    <?php
    exit;
}

header('Content-Type: application/json; charset=utf-8');

$token = $_POST['token'] ?? '';
if (!hash_equals(MIGRATE_TOKEN, $token)) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$pdo = db();

$schemaFile = __DIR__ . '/../docs/schema.sql';
if (!file_exists($schemaFile)) {
    http_response_code(500);
    echo json_encode(['error' => 'docs/schema.sql introuvable — uploader tout le repo, pas seulement setup/']);
    exit;
}
$sql = file_get_contents($schemaFile);
$sansCommentaires = preg_replace('/^--.*$/m', '', $sql);
$statements = array_filter(array_map('trim', explode(';', $sansCommentaires)));
$tablesCreees = [];
foreach ($statements as $stmt) {
    if ($stmt === '' || stripos($stmt, 'SET NAMES') === 0) continue;
    $pdo->exec($stmt);
    if (preg_match('/CREATE TABLE IF NOT EXISTS (\w+)/i', $stmt, $m)) {
        $tablesCreees[] = $m[1];
    }
}

$dataDir = __DIR__ . '/../data/';
$files = glob($dataDir . 'state*.json') ?: [];
sort($files);

if (empty($files)) {
    echo json_encode(['ok' => true, 'tables' => $tablesCreees, 'fichiers' => [], 'message' => 'Aucun fichier data/state*.json trouvé — rien à importer.']);
    exit;
}

$rapport = [];
$pdo->beginTransaction();
try {
    foreach ($files as $file) {
        $base = basename($file, '.json');
        $user = $base === 'state' ? '' : substr($base, 6); // 'state_' = 6 caractères
        $contenu = file_get_contents($file);
        if ($contenu === false) {
            throw new RuntimeException("Lecture impossible : $file");
        }
        $rev = md5($contenu);

        $pdo->prepare(
            'INSERT INTO pc_state (nom_utilisateur, json_data, rev) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE json_data = VALUES(json_data), rev = VALUES(rev)'
        )->execute([$user, $contenu, $rev]);

        $verif = $pdo->prepare('SELECT json_data, rev FROM pc_state WHERE nom_utilisateur = ?');
        $verif->execute([$user]);
        $row = $verif->fetch();
        $identique = $row !== false && $row['json_data'] === $contenu && $row['rev'] === $rev;

        $rapport[] = [
            'fichier'   => basename($file),
            'user'      => $user,
            'octets'    => strlen($contenu),
            'identique' => $identique,
        ];

        if (!$identique) {
            throw new RuntimeException("Vérification échouée pour $file — contenu importé différent du fichier source");
        }
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode([
        'error'   => 'Migration annulée (transaction annulée, aucune donnée écrite) : ' . $e->getMessage(),
        'rapport' => $rapport,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

echo json_encode([
    'ok'       => true,
    'tables'   => $tablesCreees,
    'fichiers' => $rapport,
    'message'  => count($rapport) . " fichier(s) importé(s) et vérifié(s) identiques. Les fichiers source n'ont pas été modifiés. Supprimez le dossier setup/ du serveur.",
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
```

- [ ] **Step 2: Dry-run locally against the real downloaded production files**

This proves the script's verification logic against real data, without touching production. Using the verified backup at `<projet>/backups/contrat_rural_pre_migration_2026-08-22/`:

```bash
# From the repo root:
cp <projet>/backups/contrat_rural_pre_migration_2026-08-22/data/state*.json data/
# (data/state_*.json is gitignored — this does not get committed)

CONTRAT_RURAL_TEST_DB_HOST=127.0.0.1 CONTRAT_RURAL_TEST_DB_PORT=3308 \
CONTRAT_RURAL_TEST_DB_NAME=contrat_rural_test CONTRAT_RURAL_TEST_DB_USER=contrat_rural_test \
CONTRAT_RURAL_TEST_DB_PASS=contrat_rural_test_pw CONTRAT_RURAL_TEST_SKIP_DB_CONTAINER=0 \
CONTRAT_RURAL_DB_CONFIG_PATH="$(pwd)/tests-api/config.test.php" \
  bash -c '
    docker rm -f contrat-rural-migrate-dryrun >/dev/null 2>&1 || true
    docker run -d --name contrat-rural-migrate-dryrun \
      -e MARIADB_DATABASE=contrat_rural_test -e MARIADB_USER=contrat_rural_test \
      -e MARIADB_PASSWORD=contrat_rural_test_pw -e MARIADB_ROOT_PASSWORD=rootpw-local-test-only \
      -p 3308:3306 mariadb:11 >/dev/null
    sleep 8
    php tests-api/bootstrap/setup_test_db.php
    php -S 127.0.0.1:8098 -t . >/tmp/migrate_dryrun_server.log 2>&1 &
    SERVER_PID=$!
    sleep 1
    curl -s -X POST --data "token=test-only-token-never-used" http://127.0.0.1:8098/setup/migrate_state_to_db.php
    echo
    kill $SERVER_PID
    docker rm -f contrat-rural-migrate-dryrun >/dev/null 2>&1
  '
```

Expected: JSON output with `"ok": true`, `"fichiers"` listing all 4 files (`state.json`, `state_Utilisateur1.json`, `state_Utilisateur2.json`, `state_Utilisateur2Test.json`) each with `"identique": true`.

Then clean up the copied files so they don't linger in the working tree:
```bash
rm -f data/state*.json
```

- [ ] **Step 3: Commit**

```bash
git add setup/migrate_state_to_db.php
git commit -m "Add one-shot production migration script (data/state*.json -> pc_state)"
```

---

## Task 6: CI workflow

**Files:**
- Create: `.github/workflows/tests.yml`

- [ ] **Step 1: Write `.github/workflows/tests.yml`**

```yaml
name: Tests API state.php

on:
  push:
  pull_request:

jobs:
  test:
    name: Lint + tests boîte noire (API state.php)
    runs-on: ubuntu-latest

    services:
      mariadb:
        image: mariadb:11
        env:
          MARIADB_DATABASE: contrat_rural_test
          MARIADB_USER: contrat_rural_test
          MARIADB_PASSWORD: contrat_rural_test_pw
          MARIADB_ROOT_PASSWORD: rootpw-ci-only
        ports:
          - 3308:3306
        options: >-
          --health-cmd="healthcheck.sh --connect --innodb_initialized"
          --health-interval=5s
          --health-timeout=5s
          --health-retries=10

    env:
      CONTRAT_RURAL_TEST_SKIP_DB_CONTAINER: "1"
      CONTRAT_RURAL_TEST_DB_HOST: 127.0.0.1
      CONTRAT_RURAL_TEST_DB_PORT: "3308"
      CONTRAT_RURAL_TEST_DB_NAME: contrat_rural_test
      CONTRAT_RURAL_TEST_DB_USER: contrat_rural_test
      CONTRAT_RURAL_TEST_DB_PASS: contrat_rural_test_pw

    steps:
      - name: Checkout
        uses: actions/checkout@v4

      - name: Installer PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: "8.2"
          extensions: mbstring, pdo_mysql, curl, json
          coverage: none

      - name: Lint syntaxique (php -l) de tous les fichiers PHP du repo
        run: |
          set -euo pipefail
          lint_status=0
          while IFS= read -r -d '' file; do
            if ! php -l "$file" > /tmp/lint_output.txt 2>&1; then
              echo "::error file=$file::Erreur de syntaxe PHP"
              cat /tmp/lint_output.txt
              lint_status=1
            fi
          done < <(find . -type f -name '*.php' -not -path './vendor/*' -print0)
          exit $lint_status

      - name: Attendre que MariaDB soit prête
        run: |
          set -euo pipefail
          for i in $(seq 1 60); do
            if php -r '
                try {
                    new PDO(
                        "mysql:host=" . getenv("CONTRAT_RURAL_TEST_DB_HOST") . ";port=" . getenv("CONTRAT_RURAL_TEST_DB_PORT"),
                        getenv("CONTRAT_RURAL_TEST_DB_USER"),
                        getenv("CONTRAT_RURAL_TEST_DB_PASS"),
                        [PDO::ATTR_TIMEOUT => 2]
                    );
                    exit(0);
                } catch (Throwable $e) {
                    exit(1);
                }
            '; then
              echo "Base disponible."
              exit 0
            fi
            sleep 1
          done
          echo "La base de test n'a pas répondu à temps." >&2
          exit 1

      - name: Suite de tests boîte noire (schéma + serveur + tests)
        run: bash tests-api/run.sh
```

- [ ] **Step 2: Commit**

```bash
git add .github/workflows/tests.yml
git commit -m "Add CI workflow for the api/state.php test suite"
```

Note: this does not wire the existing `tests/*.js` frontend suite into CI — that suite runs headless-Chrome-against-an-iframe and is unrelated to this migration; out of scope here.

---

## Task 7: Production cutover (manual, requires explicit go-ahead before each write to the live server)

This task touches the live OVH server and a real MySQL database used by another live app (`registre_vulnerables`). Do not execute any step against production without the project owner confirming immediately beforehand — this is exactly the kind of hard-to-reverse, shared-system action the general working agreement requires pausing for, even though the design was pre-approved.

**Files:** none (deployment/config only — no repo changes beyond what Tasks 1-6 already produced).

- [ ] **Step 1: Generate the real secrets**

```bash
openssl rand -hex 32   # → value for MIGRATE_TOKEN
```

Copy `config/db_config.sample.php` to a local, gitignored `config/db_config.php`, filling in:
- `DB_HOST` / `DB_NAME` / `DB_USER` / `DB_PASS`: the exact same values as `repos/registre-vulnerables/config/db_config.php` (same MySQL account, shared database).
- `MIGRATE_TOKEN`: the value generated above (a fresh token, not reused from `registre_vulnerables`' `SETUP_TOKEN`).

- [ ] **Step 2: Confirm with the project owner, then upload the DB scaffolding via SFTP — WITHOUT `api/state.php`**

Ask for explicit go-ahead, then upload (new and changed files only). **`api/state.php` is deliberately excluded from this step** — the old, file-based `api/state.php` must stay live on the server until the migration below has run and been verified. If the new DB-backed `api/state.php` went live before the migration imports the old files, a real user write in the meantime would land in `pc_state`, and the migration's `ON DUPLICATE KEY UPDATE` would then silently overwrite it with the stale file snapshot — silent production data loss. Uploading it separately, after the import is verified, is the only way to avoid that.

```
config/db_config.php       (new — real secrets, from Step 1)
config/db_config.sample.php (new)
config/.htaccess            (new)
api/lib/db.php               (new)
docs/schema.sql               (new)
setup/migrate_state_to_db.php (new)
```

- [ ] **Step 3: Run the migration endpoint once**

Visit `https://courson-monteloup.fr/apps/contrat_rural/setup/migrate_state_to_db.php`, submit the `MIGRATE_TOKEN` from Step 1. Confirm the JSON response has `"ok": true` and `"identique": true` for all 4 files (`state.json`, `state_Utilisateur1.json`, `state_Utilisateur2.json`, `state_Utilisateur2Test.json`) before proceeding — if any entry is `false` or the response is a `500` error, **stop**: nothing was written (the script's transaction rolled back), the original files are untouched, safe to investigate without time pressure.

- [ ] **Step 3bis: Upload `api/state.php` — this is the actual cutover moment**

Only after Step 3's `"identique": true` confirmation, upload the modified `api/state.php`. From this point on, all reads and writes go through MySQL. Keep the window between "old `api/state.php` still live" (end of Step 2) and "new `api/state.php` uploaded" (this step) as short as possible — ideally confirm with the project owner that nobody is actively using the app during that window. Any save that happens during that window is written to the old file-based storage, and since the migration in Step 3 has already run, that file will not be picked up again — the write would be silently lost from the app's point of view once the new `api/state.php` goes live.

- [ ] **Step 4: Spot-check through the real app**

Open `contrat_rural.html` on the live site, switch between the existing users (Utilisateur1, Utilisateur2, Utilisateur2Test), and confirm the data displayed matches what's in the pre-migration backup — this exercises the new DB-backed `api/state.php` through the real client, not just the test suite.

- [ ] **Step 5: Remove the setup script from the server**

Delete `setup/migrate_state_to_db.php` (and the `setup/` directory if now empty) from the OVH server via SFTP — same reasoning as `registre-vulnerables`' `setup/setup_registre.php`: a POST-protected script with a static token should not stay reachable indefinitely.

- [ ] **Step 6: Push the branch**

Ask the project owner before pushing (per the standing git safety rule): `git push origin main`.

- [ ] **Step 7: Update Claude memory (separate step, needs its own approval)**

This plan does not update `.claude` memory files automatically. After cutover, propose updates to:
- `contrat_rural/project.md` — record the new MySQL-backed storage and the shared-database architecture.
- `registre_vulnerables/project.md` (and/or a new note) — record that the "isolated database" decision was explicitly overridden on 2026-08-22 to share the account with `contrat-rural`, and why.

Wait for the project owner's explicit approval before writing either memory file, per the standing rule never to modify files — including memory — without confirmation first.
