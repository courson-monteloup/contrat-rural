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
