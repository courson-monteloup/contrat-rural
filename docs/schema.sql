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

-- Rotation PAR UTILISATEUR (api/state.php, backupState) : au plus une sauvegarde
-- toutes les 5 minutes ; les 30 plus récentes, puis la plus récente de chaque jour
-- sur 90 jours. Lignes nom_utilisateur = '@<version>' : versions écrasées par un
-- choix explicite (conflit tranché, import, duplication), JAMAIS purgées. Jamais de purge croisée
-- entre utilisateurs différents. Aucune sauvegarde quand le contenu envoyé est
-- identique à la version enregistrée.
-- Collation _ci : « Budget » et « budget » désignent la même ligne — state.php
-- refuse (409 NameCollision) un nom qui ne diffère d'un existant que par la
-- casse ou les accents ; aucune migration de la colonne n'est nécessaire.
CREATE TABLE IF NOT EXISTS pc_state_backups (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom_utilisateur VARCHAR(30) NOT NULL,
  json_data       LONGTEXT NOT NULL,
  saved_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pc_state_backups_user_id (nom_utilisateur, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Paramètres communs à toutes les versions et à tous les comptes (api/parametres.php).
-- Aujourd'hui une seule clé : 'taux_fctva', en fraction (0.16404000 = 16,404 %).
-- Ligne absente = jamais modifié : chaque version utilise le taux de son propre JSON.
-- En production, exécuter seulement ce CREATE TABLE (phpMyAdmin) : NE PAS relancer
-- setup/migrate_state_to_db.php, qui réimporterait data/state*.json par-dessus pc_state.
CREATE TABLE IF NOT EXISTS pc_parametres (
  cle         VARCHAR(40) NOT NULL PRIMARY KEY,
  valeur      DECIMAL(16,8) NOT NULL,
  modifie_par VARCHAR(190) NULL,
  modifie_le  DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
