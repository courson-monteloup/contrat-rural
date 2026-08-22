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

        // Defense-in-depth : un nom de fichier réel avec des caractères que
        // sanitizeUser() (api/state.php) supprimerait importerait vers une clé
        // que l'application ne pourra plus jamais atteindre, tout en rapportant
        // "identique": true (la vérification ne compare qu'à ce qui a été
        // inséré, pas à ce que l'appli lira ensuite). Les noms de fichiers sont
        // normalement contrôlés (créés par cette appli), donc ce cas ne devrait
        // jamais se produire — mais on le rejette explicitement plutôt que de
        // l'importer silencieusement dans un coin mort.
        $userAttendu = preg_replace('/[^a-zA-Z0-9\-_àâéèêëîïôùûüçÀÂÉÈÊËÎÏÔÙÛÜÇ]/u', '', $user);
        if ($userAttendu !== $user || strlen($user) > 30) {
            $rapport[] = [
                'fichier'   => basename($file),
                'user'      => $user,
                'octets'    => null,
                'identique' => false,
                'erreur'    => 'Nom d\'utilisateur dérivé du fichier contient des caractères que sanitizeUser() supprimerait (ou dépasse 30 caractères) — fichier ignoré, voir setup/migrate_state_to_db.php.',
            ];
            throw new RuntimeException("Nom d'utilisateur invalide dérivé de $file (correspondrait à une clé inatteignable après sanitizeUser())");
        }

        $contenu = file_get_contents($file);
        if ($contenu === false) {
            throw new RuntimeException("Lecture impossible : $file");
        }
        $rev = md5($contenu);

        // Filet de sécurité contre un re-run accidentel post-cutover : si une
        // ligne existe déjà pour cet utilisateur (le cutover a eu lieu et
        // l'appli a déjà écrit dessus), on la sauvegarde avant de l'écraser —
        // même schéma que backupState() dans api/state.php. Un re-run devient
        // ainsi récupérable (l'ancien contenu live est dans pc_state_backups)
        // au lieu d'un écrasement silencieux et irréversible.
        $existant = $pdo->prepare('SELECT json_data FROM pc_state WHERE nom_utilisateur = ?');
        $existant->execute([$user]);
        $ligneExistante = $existant->fetch();
        if ($ligneExistante !== false) {
            $pdo->prepare('INSERT INTO pc_state_backups (nom_utilisateur, json_data) VALUES (?, ?)')
                ->execute([$user, $ligneExistante['json_data']]);
        }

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
