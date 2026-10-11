<?php
declare(strict_types=1);

/**
 * Pièces jointes : envoi (api/upload.php) puis lecture par api/file.php, qui
 * exige une session. (Le blocage de l'accès direct à uploads/ est une règle
 * Apache — uploads/.htaccess — que php -S n'applique pas : à vérifier en prod.)
 */

function envoyer_png(string $baseUrl, string $itemId): array {
    $tmp = tempnam(sys_get_temp_dir(), 'png');
    // PNG 1×1 valide
    file_put_contents($tmp, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
    $ch = curl_init($baseUrl . '/api/upload.php');
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['X-Test-Compte: 1', 'X-CSRF-Token: csrf-test'],
        CURLOPT_POSTFIELDS => ['item_id' => $itemId, 'file_type' => 'photos',
                               'files[0]' => new CURLFile($tmp, 'image/png', 'photo test.png')],
    ]);
    $raw = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unlink($tmp);
    return ['status' => $status, 'raw' => (string)$raw, 'json' => json_decode((string)$raw, true)];
}

function lire_fichier(string $baseUrl, string $name, bool $connecte): array {
    $ch = curl_init($baseUrl . '/api/file.php?name=' . urlencode($name));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $connecte ? ['X-Test-Compte: 1'] : []]);
    $raw = curl_exec($ch);
    return ['status' => curl_getinfo($ch, CURLINFO_HTTP_CODE),
            'type' => curl_getinfo($ch, CURLINFO_CONTENT_TYPE), 'raw' => $raw];
}

$GLOBALS['__pj_base'] = getenv('CONTRAT_RURAL_TEST_BASE_URL') ?: 'http://127.0.0.1:8098/apps/contrat_rural';

t('photo envoyée puis relue par api/file.php (connecté)', function () {
    $up = envoyer_png($GLOBALS['__pj_base'], 'itest');
    assert_status($up, 200);
    $nom = $up['json']['uploaded'][0] ?? null;
    assert_true(is_string($nom), 'nom du fichier renvoyé — réponse : ' . $up['raw']);
    $r = lire_fichier($GLOBALS['__pj_base'], $nom, true);
    assert_eq(200, $r['status']);
    assert_eq('image/png', $r['type']);
    $GLOBALS['__pj_nom'] = $nom;
});

t('api/file.php sans session → 401', function () {
    $r = lire_fichier($GLOBALS['__pj_base'], $GLOBALS['__pj_nom'] ?? 'x.png', false);
    assert_eq(401, $r['status']);
});

t('api/file.php refuse la remontée d\'arborescence et les fichiers cachés', function () {
    foreach (['../config/db_config.php', '../api/state.php', '.htaccess', '../../portail/api/lib/auth.php'] as $nom) {
        $r = lire_fichier($GLOBALS['__pj_base'], $nom, true);
        assert_eq(404, $r['status'], $nom);
    }
});

t('api/delete_file.php n\'existe plus', function () {
    $ch = curl_init($GLOBALS['__pj_base'] . '/api/delete_file.php');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => '{"name":".htaccess"}', CURLOPT_HTTPHEADER => ['X-Test-Compte: 1', 'X-CSRF-Token: csrf-test']]);
    curl_exec($ch);
    assert_eq(404, curl_getinfo($ch, CURLINFO_HTTP_CODE));
});
