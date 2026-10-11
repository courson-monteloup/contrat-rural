<?php
declare(strict_types=1);

/**
 * Sauvegardes avant écrasement (api/state.php, backupState) :
 *  - au plus une toutes les 5 minutes (chaque modification de champ est une écriture) ;
 *  - les 30 plus récentes gardées, puis la plus récente de chaque jour sur 90 jours ;
 *  - aucune purge croisée entre utilisateurs.
 * Les dates passées sont simulées en base (seules écritures directes de la suite :
 * l'API ne permet pas de dater une sauvegarde).
 */

function inserer_backups(string $user, string $contenu, int $nb, string $intervalle): void {
    $ins = test_db()->prepare("INSERT INTO pc_state_backups (nom_utilisateur, json_data, saved_at) VALUES (?, ?, NOW() - INTERVAL $intervalle)");
    for ($i = 0; $i < $nb; $i++) $ins->execute([$user, $contenu . $i]);
}
function contenus_backups(string $user): array {
    $stmt = test_db()->prepare('SELECT json_data FROM pc_state_backups WHERE nom_utilisateur = ? ORDER BY id');
    $stmt->execute([$user]);
    return array_column($stmt->fetchAll(), 'json_data');
}

t('écritures rapprochées : une seule sauvegarde par tranche de 5 minutes', function () {
    $user = unique_marker('backup');
    $c = api();
    for ($i = 0; $i < 12; $i++) {
        $resp = $c->postState($user, json_encode(['items' => [['n' => $i]], 'parametres' => []]));
        assert_status($resp, 200, "écriture #$i");
    }
    assert_eq(1, backups_count_for_user($user));
});

t('nouvelle sauvegarde quand la précédente a plus de 5 minutes', function () {
    $user = unique_marker('backup5');
    $c = api();
    $c->postState($user, json_encode(['items' => [['n' => 0]], 'parametres' => []]));
    $c->postState($user, json_encode(['items' => [['n' => 1]], 'parametres' => []]));
    test_db()->prepare('UPDATE pc_state_backups SET saved_at = NOW() - INTERVAL 10 MINUTE WHERE nom_utilisateur = ?')->execute([$user]);
    $c->postState($user, json_encode(['items' => [['n' => 2]], 'parametres' => []]));
    assert_eq(2, backups_count_for_user($user));
});

t('au-delà de 30 sauvegardes du jour, seules les 30 plus récentes restent', function () {
    $user = unique_marker('backup30');
    $c = api();
    $c->postState($user, json_encode(['items' => [], 'parametres' => []]));
    inserer_backups($user, 'ancien', 40, '10 MINUTE');
    $c->postState($user, json_encode(['items' => [['n' => 'dernier']], 'parametres' => []]));
    $contenus = contenus_backups($user);
    assert_eq(30, count($contenus));
    assert_eq('ancien11', $contenus[0], 'les 11 plus anciennes du jour sont purgées');
});

t('une sauvegarde par jour est gardée sur 90 jours, au-delà elle est purgée', function () {
    $user = unique_marker('backupJour');
    $c = api();
    $c->postState($user, json_encode(['items' => [], 'parametres' => []]));
    inserer_backups($user, 'j-200 ', 1, '200 DAY');
    inserer_backups($user, 'j-3 ', 2, '3 DAY');
    inserer_backups($user, 'aujourdhui', 35, '10 MINUTE');
    $c->postState($user, json_encode(['items' => [['n' => 'x']], 'parametres' => []]));
    $contenus = contenus_backups($user);
    assert_true(in_array('j-3 1', $contenus, true), 'la dernière sauvegarde de J-3 est gardée');
    assert_true(!in_array('j-3 0', $contenus, true), 'une seule par jour');
    assert_true(!in_array('j-200 0', $contenus, true), 'au-delà de 90 jours : purgée');
    assert_eq(31, count($contenus), '30 récentes + 1 pour J-3');
});

t('les sauvegardes d\'un utilisateur ne sont jamais purgées par les écritures d\'un autre', function () {
    $userA = unique_marker('backupA');
    $userB = unique_marker('backupB');
    $c = api();
    $c->postState($userA, json_encode(['items' => [], 'parametres' => []]));
    inserer_backups($userA, 'a', 3, '10 MINUTE');
    $countABefore = backups_count_for_user($userA);
    $c->postState($userB, json_encode(['items' => [], 'parametres' => []]));
    inserer_backups($userB, 'b', 40, '10 MINUTE');
    $c->postState($userB, json_encode(['items' => [['n' => 1]], 'parametres' => []]));
    assert_eq($countABefore, backups_count_for_user($userA), 'les sauvegardes de A ne doivent pas bouger');
});
