<?php
declare(strict_types=1);

/**
 * api/parametres.php — taux FCTVA commun à toutes les versions et tous les comptes.
 */

t('taux jamais modifié → taux_fctva null (chaque version garde le sien)', function () {
    $r = api()->getParametres();
    assert_status($r, 200);
    assert_has_key($r['json'], 'taux_fctva');
    assert_eq(null, $r['json']['taux_fctva']);
});

t('un compte modifie le taux → un autre compte lit la nouvelle valeur', function () {
    global $baseUrl;
    $r = (new ApiClient($baseUrl, '1'))->postParametres('{"taux_fctva":0.175}');
    assert_status($r, 200);
    assert_eq(0.175, $r['json']['taux_fctva']);

    $lu = (new ApiClient($baseUrl, '2'))->getParametres();
    assert_status($lu, 200);
    assert_eq(0.175, $lu['json']['taux_fctva']);
});

t("la date et l'auteur de la modification sont enregistrés", function () {
    global $baseUrl;
    (new ApiClient($baseUrl, '7'))->postParametres('{"taux_fctva":0.16404}');
    $lu = api()->getParametres();
    assert_eq(0.16404, $lu['json']['taux_fctva']);
    assert_eq('compte7', $lu['json']['modifie_par']);
    assert_true(abs(time() - strtotime($lu['json']['modifie_le'])) < 60, 'modifie_le : ' . $lu['json']['modifie_le']);
});

t('valeurs invalides → 400, taux inchangé', function () {
    api()->postParametres('{"taux_fctva":0.16404}');
    foreach (['{"taux_fctva":-0.1}', '{"taux_fctva":1.01}', '{"taux_fctva":"0.2"}', '{"taux_fctva":null}', '{"taux_fctva":true}', '{}', '[]', 'pas du json', ''] as $corps) {
        assert_status(api()->postParametres($corps), 400, $corps);
    }
    assert_eq(0.16404, api()->getParametres()['json']['taux_fctva']);
});

t('bornes 0 et 1 acceptées (entiers JSON compris)', function () {
    assert_status(api()->postParametres('{"taux_fctva":0}'), 200);
    assert_true((float)api()->getParametres()['json']['taux_fctva'] === 0.0);
    assert_status(api()->postParametres('{"taux_fctva":1}'), 200);
    api()->postParametres('{"taux_fctva":0.16404}');
});

t('sans session → 401 en lecture et en écriture', function () {
    global $baseUrl;
    $anonyme = new ApiClient($baseUrl, null);
    assert_status($anonyme->getParametres(), 401);
    assert_status($anonyme->postParametres('{"taux_fctva":0.5}'), 401);
});

t('écriture sans jeton CSRF → 403, taux inchangé', function () {
    global $baseUrl;
    assert_status((new ApiClient($baseUrl, '1', null))->postParametres('{"taux_fctva":0.5}'), 403);
    assert_eq(0.16404, api()->getParametres()['json']['taux_fctva']);
});

t('méthode non supportée → 405', function () {
    assert_status(api()->postParametres('', 'DELETE'), 405);
});

t("modifier le taux ne touche aucune version enregistrée", function () {
    $c = api();
    $user = unique_marker('fctva');
    $corps = json_encode(['items' => [], 'parametres' => ['taux_fctva' => 0.16404]]);
    $c->postState($user, $corps);
    $rev = $c->getState($user)['headers']['x-state-rev'];
    $c->postParametres('{"taux_fctva":0.2}');
    $apres = $c->getState($user);
    assert_eq($corps, $apres['raw']);
    assert_eq($rev, $apres['headers']['x-state-rev']);
    $c->postParametres('{"taux_fctva":0.16404}');
});

// En dernier : supprime puis recrée la table (déploiement fait avant sa création en base).
t('table absente → lecture OK (null), écriture 503 explicite', function () {
    $pdo = test_db();
    $creation = $pdo->query('SHOW CREATE TABLE pc_parametres')->fetch(PDO::FETCH_NUM)[1];
    $pdo->exec('DROP TABLE pc_parametres');
    try {
        $r = api()->getParametres();
        assert_status($r, 200);
        assert_eq(null, $r['json']['taux_fctva']);
        assert_status(api()->postParametres('{"taux_fctva":0.2}'), 503);
    } finally {
        $pdo->exec($creation);
    }
});
