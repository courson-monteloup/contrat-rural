<?php
declare(strict_types=1);

/**
 * Verrouillage optimiste : le client renvoie X-Base-Rev, comparé au rev
 * courant avant d'accepter l'écriture.
 */

t('POST avec X-Base-Rev correspondant à l\'état courant est accepté', function () {
    $user = unique_marker('lock');
    $c = api();
    $body1 = json_encode(['items' => [], 'parametres' => []]);
    $first = $c->postState($user, $body1);
    assert_status($first, 200);

    $body2 = json_encode(['items' => [['id' => 2]], 'parametres' => []]);
    $second = $c->postState($user, $body2, $first['json']['rev']);
    assert_status($second, 200);
});

t('POST avec X-Base-Rev périmé → 409, écriture refusée', function () {
    $user = unique_marker('lock');
    $c = api();
    $body1 = json_encode(['items' => [], 'parametres' => []]);
    $c->postState($user, $body1);

    // Un autre agent écrit entre-temps.
    $bodyConcurrent = json_encode(['items' => [['id' => 'concurrent']], 'parametres' => []]);
    $c->postState($user, $bodyConcurrent);

    // Le premier client tente d'écrire avec l'ancien rev (périmé).
    $bodyStale = json_encode(['items' => [['id' => 'stale']], 'parametres' => []]);
    $resp = $c->postState($user, $bodyStale, md5($body1));
    assert_status($resp, 409);

    // L'état doit rester celui écrit entre-temps, pas $bodyStale.
    $get = $c->getState($user);
    assert_eq($bodyConcurrent, $get['raw']);
});

t('premier POST sur un utilisateur nouveau avec X-Base-Rev vide est accepté', function () {
    $user = unique_marker('lock_new');
    $c = api();
    $body = json_encode(['items' => [], 'parametres' => []]);
    $resp = $c->postState($user, $body, '');
    assert_status($resp, 200);
});

t('POST sans en-tête X-Base-Rev → 428, rien n\'est écrit (plus d\'écriture aveugle)', function () {
    $user = unique_marker('sans_rev');
    $c = api();
    $body = json_encode(['items' => [['id' => 'v1']], 'parametres' => []]);
    $c->postState($user, $body, '');
    $resp = $c->rawRequest('POST', ['user' => $user], json_encode(['items' => [], 'parametres' => []]));
    assert_status($resp, 428);
    assert_eq($body, $c->getState($user)['raw']);
});
