<?php
declare(strict_types=1);

/**
 * Protections ajoutées le 11/10/2026 (audit) : sauvegarde identique sans effet,
 * noms de version confondus par la collation MySQL, verrou optimiste atomique
 * entre deux requêtes réellement simultanées.
 */

t('POST d\'un contenu identique : 200 même avec une révision périmée, sans sauvegarde en double', function () {
    $user = unique_marker('idem');
    $c = api();
    $body = json_encode(['items' => [['id' => 'x']], 'parametres' => []]);
    $first = $c->postState($user, $body, '');
    assert_status($first, 200);
    $avant = backups_count_for_user($user);
    // Même contenu, envoyé avec l'ancienne révision ('' = création) : ce n'est pas un conflit
    $second = $c->postState($user, $body, '');
    assert_status($second, 200, 'pas de faux conflit');
    assert_eq($first['json']['rev'], $second['json']['rev']);
    assert_eq($avant, backups_count_for_user($user), 'aucune sauvegarde ajoutée');
});

t('POST d\'un contenu différent avec une révision périmée : toujours 409', function () {
    $user = unique_marker('idem409');
    $c = api();
    $c->postState($user, json_encode(['items' => [], 'parametres' => []]), '');
    $resp = $c->postState($user, json_encode(['items' => [['id' => 'autre']], 'parametres' => []]), '');
    assert_status($resp, 409);
});

t('GET d\'un nom qui ne diffère que par la casse : 409 NameCollision, pas les données de l\'autre version', function () {
    $base = unique_marker('Budget');
    $c = api();
    $c->postState($base, json_encode(['items' => [['id' => 'secret']], 'parametres' => []]), '');
    $resp = $c->getState(strtolower($base) === $base ? strtoupper($base) : strtolower($base));
    assert_status($resp, 409);
    assert_eq('NameCollision', $resp['json']['error'] ?? null);
    assert_eq($base, $resp['json']['existing'] ?? null);
});

t('POST sur un nom qui ne diffère que par les accents : 409, la version existante est intacte', function () {
    $suffixe = bin2hex(random_bytes(4));
    $c = api();
    $body = json_encode(['items' => [['id' => 'original']], 'parametres' => []]);
    $c->postState('Équipe' . $suffixe, $body, '');
    $resp = $c->postState('Equipe' . $suffixe, json_encode(['items' => [], 'parametres' => []]), '');
    assert_status($resp, 409);
    assert_eq($body, $c->getState('Équipe' . $suffixe)['raw']);
});

t('copy vers un nom en collision : 409, la cible existante est intacte', function () {
    $c = api();
    $src = unique_marker('src');
    $dst = unique_marker('Dst');
    $c->postState($src, json_encode(['items' => [['id' => 's']], 'parametres' => []]), '');
    $bodyDst = json_encode(['items' => [['id' => 'd']], 'parametres' => []]);
    $c->postState($dst, $bodyDst, '');
    $resp = $c->copy($src, strtolower($dst));
    assert_status($resp, 409);
    assert_eq($bodyDst, $c->getState($dst)['raw']);
});

t('deux POST simultanés avec la même révision : un seul passe, l\'autre reçoit 409', function () {
    $user = unique_marker('concurrent');
    $c = api();
    $init = $c->postState($user, json_encode(['items' => [], 'parametres' => []]), '');
    $rev = $init['json']['rev'];
    $baseUrl = getenv('CONTRAT_RURAL_TEST_BASE_URL') ?: 'http://127.0.0.1:8098/apps/contrat_rural';
    $statuts = [];
    // Plusieurs essais : il faut que les deux requêtes se chevauchent réellement.
    for ($essai = 0; $essai < 5; $essai++) {
        $mh = curl_multi_init();
        $handles = [];
        foreach (['A', 'B'] as $qui) {
            $ch = curl_init($baseUrl . '/api/state.php?user=' . urlencode($user));
            curl_setopt_array($ch, [
                CURLOPT_CUSTOMREQUEST  => 'POST',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POSTFIELDS     => json_encode(['items' => [['par' => $qui, 'essai' => $essai]], 'parametres' => []]),
                CURLOPT_HTTPHEADER     => ['X-Test-Compte: 1', 'X-CSRF-Token: csrf-test', 'X-Base-Rev: ' . $rev],
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$qui] = $ch;
        }
        do { $status = curl_multi_exec($mh, $actifs); if ($actifs) curl_multi_select($mh); } while ($actifs && $status === CURLM_OK);
        $s = [];
        foreach ($handles as $qui => $ch) {
            $s[$qui] = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_multi_remove_handle($mh, $ch);
        }
        curl_multi_close($mh);
        sort($s);
        $statuts[] = implode(',', $s);
        $rev = $c->getState($user)['headers']['x-state-rev'];
    }
    foreach ($statuts as $i => $paire) {
        assert_eq('200,409', $paire, "essai #$i : un seul gagnant, aucune écriture perdue en silence");
    }
});

t('remplacement choisi (X-Remplace-Version) : la version écrasée est épinglée et survit à la rotation', function () {
    $user = unique_marker('epingle');
    $c = api();
    $travailA = json_encode(['items' => [['id' => 'TRAVAIL-A']], 'parametres' => []]);
    $c->postState($user, $travailA, '');
    $rev = $c->getState($user)['headers']['x-state-rev'];
    $resp = $c->rawRequest('POST', ['user' => $user], json_encode(['items' => [['id' => 'version-locale']], 'parametres' => []]),
                           ['X-Base-Rev: ' . $rev, 'X-Remplace-Version: 1']);
    assert_status($resp, 200);
    // 40 modifications ensuite, espacées de plus de 5 minutes (simulé)
    for ($i = 0; $i < 40; $i++) {
        test_db()->prepare('UPDATE pc_state_backups SET saved_at = saved_at - INTERVAL 6 MINUTE WHERE nom_utilisateur = ?')->execute([$user]);
        $c->postState($user, json_encode(['items' => [['n' => $i]], 'parametres' => []]));
    }
    $stmt = test_db()->prepare('SELECT json_data FROM pc_state_backups WHERE nom_utilisateur = ?');
    $stmt->execute(['@' . $user]);
    assert_eq([$travailA], array_column($stmt->fetchAll(), 'json_data'), 'TRAVAIL-A conservé (épinglé)');
});

t('duplication (copy) : la cible écrasée est épinglée', function () {
    $c = api();
    $src = unique_marker('src');
    $dst = unique_marker('dst');
    $c->postState($src, json_encode(['items' => [['id' => 's']], 'parametres' => []]), '');
    $bodyDst = json_encode(['items' => [['id' => 'travail-dst']], 'parametres' => []]);
    $c->postState($dst, $bodyDst, '');
    assert_status($c->copy($src, $dst), 200);
    $stmt = test_db()->prepare('SELECT json_data FROM pc_state_backups WHERE nom_utilisateur = ?');
    $stmt->execute(['@' . $dst]);
    assert_eq([$bodyDst], array_column($stmt->fetchAll(), 'json_data'));
});

t('nouvel essai après réponse perdue (même contenu, autre identifiant d\'envoi) : 200, pas de faux 409', function () {
    $user = unique_marker('reessai');
    $c = api();
    $v1 = json_encode(['items' => [['id' => 'x']], 'parametres' => [], 'journalEnvois' => ['e1'], 'lastModified' => '2026-10-10']);
    $first = $c->postState($user, $v1, '');
    assert_status($first, 200);
    $retry = json_encode(['items' => [['id' => 'x']], 'parametres' => [], 'journalEnvois' => ['e2'], 'lastModified' => '2026-10-11']);
    $resp = $c->postState($user, $retry, '');   // révision de base périmée ('' au lieu de r1)
    assert_status($resp, 200);
    assert_eq($first['json']['rev'], $resp['json']['rev'], 'version inchangée');
    assert_eq($v1, $c->getState($user)['raw']);
});

t('même identifiant d\'envoi mais contenu différent, révision périmée : 409', function () {
    $user = unique_marker('reessai409');
    $c = api();
    $c->postState($user, json_encode(['items' => [['id' => 'x']], 'parametres' => [], 'journalEnvois' => ['e1']]), '');
    $resp = $c->postState($user, json_encode(['items' => [['id' => 'AUTRE']], 'parametres' => [], 'journalEnvois' => ['e1']]), '');
    assert_status($resp, 409);
});

t('duplication : le journal des envois de la destination est conservé', function () {
    $c = api();
    $src = unique_marker('jsrc');
    $dst = unique_marker('jdst');
    $c->postState($src, json_encode(['items' => [['id' => 's']], 'parametres' => [], 'journalEnvois' => ['s1']]), '');
    $c->postState($dst, json_encode(['items' => [['id' => 'd']], 'parametres' => [], 'journalEnvois' => ['d1', 'd2']]), '');
    assert_status($c->copy($src, $dst), 200);
    $copie = json_decode($c->getState($dst)['raw'], true);
    assert_eq([['id' => 's']], $copie['items'], 'contenu de la source');
    assert_eq(['d1', 'd2', 's1'], $copie['journalEnvois'], 'journaux fusionnés');
    assert_eq(md5($c->getState($dst)['raw']), $c->getState($dst)['headers']['x-state-rev'], 'révision cohérente');
});
