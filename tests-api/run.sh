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
