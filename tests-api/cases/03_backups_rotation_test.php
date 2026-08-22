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
