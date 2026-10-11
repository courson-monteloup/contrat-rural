<?php
declare(strict_types=1);

/**
 * GET/POST round-trip de base sur api/state.php : écriture puis relecture
 * identique, absence d'état pour un utilisateur inconnu, validations de
 * base, et rejet sans session / sans jeton CSRF.
 */

t('utilisateur inconnu → GET renvoie null et un X-State-Rev vide', function () {
    $c = api();
    $resp = $c->getState('inconnu_' . unique_marker());
    assert_status($resp, 200);
    assert_eq('null', trim($resp['raw']));
    assert_eq('', $resp['headers']['x-state-rev'] ?? 'ABSENT');
});

t('POST puis GET renvoie le même contenu et le même rev', function () {
    $user = unique_marker('roundtrip');
    $c = api();
    $body = json_encode(['items' => [['id' => 1]], 'parametres' => ['taux_tva_defaut' => 10]]);

    $post = $c->postState($user, $body);
    assert_status($post, 200);
    assert_true($post['json']['ok'] ?? false);
    $rev = $post['json']['rev'];
    assert_eq(md5($body), $rev);

    $get = $c->getState($user);
    assert_status($get, 200);
    assert_eq($body, $get['raw']);
    assert_eq($rev, $get['headers']['x-state-rev'] ?? null);
    $maj = strtotime($get['headers']['x-state-updated'] ?? '');
    assert_true($maj !== false && abs($maj - time()) < 120, "X-State-Updated = heure d'enregistrement");
});

t('POST avec JSON invalide → 400', function () {
    $c = api();
    $resp = $c->postState(unique_marker(), '{not valid json');
    assert_status($resp, 400);
});

t('POST sans champ items/parametres → 400', function () {
    $c = api();
    $resp = $c->postState(unique_marker(), json_encode(['foo' => 'bar']));
    assert_status($resp, 400);
});

t('requête sans session portail → 401', function () {
    $baseUrl = getenv('CONTRAT_RURAL_TEST_BASE_URL') ?: 'http://127.0.0.1:8098/apps/contrat_rural';
    $c = new ApiClient($baseUrl, null);
    $resp = $c->getState('peu-importe');
    assert_status($resp, 401);
});

t('écriture sans jeton CSRF → 403, rien n\'est écrit', function () {
    $baseUrl = getenv('CONTRAT_RURAL_TEST_BASE_URL') ?: 'http://127.0.0.1:8098/apps/contrat_rural';
    $user = unique_marker('csrf');
    $c = new ApiClient($baseUrl, '1', null);
    $resp = $c->postState($user, json_encode(['items' => [], 'parametres' => []]));
    assert_status($resp, 403);
    assert_eq('null', trim(api()->getState($user)['raw']));
});

t('compte au mot de passe temporaire → 403', function () {
    $resp = api()->rawRequest('GET', ['user' => 'x'], null, ['X-Test-Mdp-Temporaire: 1']);
    assert_status($resp, 403);
});
