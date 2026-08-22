# Migration du stockage de contrat_rural vers MySQL (base partagée avec registre_vulnerables)

**Date** : 2026-08-22
**Statut** : validé par le référent projet, en attente de plan d'implémentation

## Contexte

L'application contrat_rural stocke aujourd'hui l'état de chaque utilisateur dans un
fichier JSON (`data/state_<user>.json`), avec verrouillage optimiste par hash MD5
(en-têtes `X-State-Rev` / `X-Base-Rev`) et une rotation de 10 sauvegardes automatiques
par utilisateur (`data/backups/`). Le code serveur concerné est `api/state.php`
(actions `GET`, `POST`, `list`, `copy`).

Le référent projet souhaite basculer ce stockage vers une base MySQL/MariaDB — celle déjà
provisionnée sur l'hébergement OVH pour l'application `registre_vulnerables`
(repo `registre-vulnerables`, déployée le 2026-08-22).

**Décision explicite qui déroge à un choix antérieur** : la base
`registre_vulnerables` avait été documentée comme isolée, jamais partagée avec les
autres apps, pour des raisons RGPD (données de santé, art. 9 — voir le commentaire
dans `config/db_config.sample.php` de ce repo et la mémoire Claude du projet
registre_vulnerables). Le référent projet a explicitement demandé un partage complet — même
compte MySQL pour les deux applications — au motif que ce sont les mêmes agents
municipaux qui ont accès aux deux applications. Cette dérogation est assumée et
documentée ici ; elle devra être répercutée dans la mémoire du projet
registre_vulnerables une fois ce plan exécuté.

## Objectif

Remplacer le stockage fichier de `api/state.php` par un stockage MySQL, **sans changer
le contrat observable par le frontend** (`contrat_rural.html`) : mêmes routes, mêmes
en-têtes, mêmes codes de retour, même format de payload JSON. Aucune modification du
JavaScript client n'est nécessaire.

## Non-objectifs

- Pas de normalisation relationnelle du contenu (`contrats`, `items`, `emprunts`,
  etc. restent un unique blob JSON en base — voir décision ci-dessous). Rien dans
  l'usage actuel n'exige de requêter les données pièce par pièce ; l'app charge et
  sauvegarde toujours l'état entier d'un coup.
- Pas de changement du stockage des fichiers uploadés (devis, photos —
  `api/upload.php`, `api/delete_file.php`, dossier `uploads/`) : ce sont des
  binaires, hors périmètre.
- Pas de changement du mécanisme d'authentification actuel de `state.php`
  (`SECRET_TOKEN` en en-tête `X-Token`) — hors périmètre de cette migration.
- Le calendrier de dépôt du dossier CoR1 (31/08) est explicitement ignoré comme
  contrainte de planification pour cette décision (demande du référent projet).

## Décision d'architecture : blob JSON en base, pas de schéma relationnel

Approche retenue après explication en langage courant au référent projet : la ligne de base
contient le JSON tel quel, comme le fichier actuel, simplement rangé en base plutôt
que sur disque. Rejeté : éclater le JSON en tables par sous-objet (contrats, items,
catégories, emprunts...) — chantier disproportionné, schéma JS encore instable
(state v3.0, cf. mémoire projet), et aucun besoin de requêtage SQL partiel identifié.

## Schéma SQL (préfixe `pc_` = "projets_courson")

```sql
CREATE TABLE IF NOT EXISTS pc_state (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom_utilisateur VARCHAR(30) NOT NULL,       -- '' = état partagé (équivalent state.json)
  json_data       LONGTEXT NOT NULL,
  rev             CHAR(32) NOT NULL,          -- md5(json_data), recalculé à chaque écriture
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pc_state_user (nom_utilisateur)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pc_state_backups (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom_utilisateur VARCHAR(30) NOT NULL,
  json_data       LONGTEXT NOT NULL,
  saved_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pc_state_backups_user_saved (nom_utilisateur, saved_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

(Colonne nommée `nom_utilisateur`, pas `user` — `USER` figure dans la liste des mots-clés MySQL, ambigu selon le contexte de requête ; `nom_utilisateur` l'évite complètement et reste cohérent avec le style français des autres colonnes du schéma.)

Rotation des sauvegardes : après chaque `INSERT` dans `pc_state_backups` pour un
`user` donné, supprimer les lignes excédentaires au-delà des 10 plus récentes
(équivalent SQL du `glob` + `sort` + `unlink` actuel, par utilisateur uniquement,
comme aujourd'hui).

## Contrat API préservé (`api/state.php`)

| Route actuelle (fichier)                          | Nouvelle implémentation (DB)                                   |
|----------------------------------------------------|------------------------------------------------------------------|
| `GET ?user=X` lit `state_X.json`                   | `SELECT json_data, rev FROM pc_state WHERE nom_utilisateur = X`  |
| En-tête `X-State-Rev` = `md5($contenu_fichier)`    | `X-State-Rev` = colonne `rev` (déjà un md5 stocké)                |
| `POST ?user=X` écrit après vérif `X-Base-Rev`      | `SELECT rev ...` pour comparer, puis `INSERT ... ON DUPLICATE KEY UPDATE` |
| Sauvegarde avant écrasement (`doBackup`)            | `INSERT INTO pc_state_backups` avant le `UPDATE`, puis purge >10  |
| `action=list`                                       | `SELECT user, updated_at FROM pc_state`                          |
| `action=copy&from=A&to=B`                           | backup de B, puis copie de la ligne A vers B (upsert)             |
| Absence de fichier → `X-State-Rev: ''` + `null`     | Absence de ligne → même comportement                              |

Codes d'erreur, formats de réponse JSON et limite de taille (500 000 caractères)
inchangés.

## Accès base de données

- Nouveau fichier `config/db_config.php` dans le repo `contrat-rural` (jamais
  commité, protégé par `.htaccess`, sur le modèle exact de
  `registre-vulnerables/config/db_config.sample.php`) : mêmes `DB_HOST`, `DB_NAME`,
  `DB_USER`, `DB_PASS` que `registre_vulnerables` (même compte MySQL, décision
  ci-dessus).
- Nouveau `api/lib/db.php`, calqué sur celui de `registre-vulnerables` (connexion
  PDO paresseuse, override par variable d'environnement pour les tests —
  `CONTRAT_RURAL_DB_CONFIG_PATH`).

## Migration des données existantes (production)

Les fichiers `data/state_*.json` actuels sur le serveur OVH contiennent de vraies
données de travail (budgets CoR1 en cours). Procédure :

1. Sauvegarde manuelle des fichiers actuels du serveur (téléchargement SFTP local
   avant toute action) — filet de sécurité indépendant des backups applicatifs.
2. Créer les tables `pc_state` / `pc_state_backups` (script SQL ci-dessus, rejoué
   une fois comme `docs/schema.sql` de registre-vulnerables).
3. Script one-shot (`setup/migrate_state_to_db.php`, supprimé du serveur après
   usage comme le `setup/` de registre-vulnerables) : lit chaque
   `data/state_*.json` existant, insère dans `pc_state` avec le `rev` recalculé.
4. Vérification : comparer le contenu de chaque ligne insérée au fichier source
   (diff exact) avant de considérer la migration réussie.
5. Déploiement du nouveau `api/state.php` (bascule effective) seulement après
   validation de l'étape 4.
6. Les fichiers `data/state_*.json` et `data/backups/` restent sur le serveur,
   inchangés, comme filet de secours (pas de suppression immédiate). Rollback =
   redéployer l'ancien `api/state.php` depuis git, aucune perte de données.

## Tests

Il n'existe aujourd'hui aucun test automatisé de `api/state.php` (les tests
existants dans `tests/*.js` couvrent uniquement la logique JS front, via une iframe
sur `contrat_rural.html`). Cette migration touche une couche non testée : on ajoute
une suite de tests PHP calquée sur le harnais déjà en place dans
`registre-vulnerables/tests/` (MariaDB jetable via Docker, `tests/run.sh`),
couvrant au minimum :

- GET/POST round-trip (écriture puis relecture identique)
- verrouillage optimiste : `X-Base-Rev` périmé → 409, pas d'écrasement
- rotation des sauvegardes : jamais plus de 10 lignes par utilisateur
- `action=list` : présence et tri des utilisateurs
- `action=copy` : la cible reçoit une sauvegarde avant écrasement
- absence d'état pour un utilisateur inconnu → réponse `null` + en-tête vide

## Risques ouverts

- Partage du compte MySQL entre les deux apps : aucune isolation technique
  d'accès entre les tables `pc_*` et les tables du registre au niveau des
  permissions MySQL (décision assumée par le référent projet, voir ci-dessus).
- Migration de données de production en pleine période de travail actif sur le
  dossier CoR1 — mitigé par la sauvegarde manuelle préalable et l'absence de
  suppression des fichiers sources.
