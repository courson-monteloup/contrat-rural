<?php
declare(strict_types=1);

/**
 * Une sauvegarde est créée avant chaque écrasement, avec une rotation qui ne
 * garde que les 10 dernières par utilisateur (aucune purge croisée entre
 * utilisateurs).
 *
 * Décompte exact pour le scénario à 12 écritures : la 1re écriture ne
 * déclenche aucune sauvegarde (aucun état existant à préserver). Chacune des
 * écritures #2 à #12 (11 écritures) sauvegarde le contenu précédent avant de
 * l'écraser, donc 11 lignes sont insérées au total dans pc_state_backups pour
 * cet utilisateur. La rotation dans backupState() (api/state.php) supprime
 * tout au-delà des 10 plus récentes après chaque insertion — elle ne déclenche
 * donc une suppression qu'à la 11e insertion (survenant à l'écriture #12),
 * ramenant le total exactement à 10. D'où l'assertion stricte ci-dessous.
 */

t('12 écritures successives laissent exactement 10 sauvegardes pour cet utilisateur', function () {
    $user = unique_marker('backup');
    $c = api();
    for ($i = 0; $i < 12; $i++) {
        $resp = $c->postState($user, json_encode(['items' => [['n' => $i]], 'parametres' => []]));
        assert_status($resp, 200, "écriture #$i");
    }
    assert_eq(10, backups_count_for_user($user));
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
