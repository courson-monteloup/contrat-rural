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
