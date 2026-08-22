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
