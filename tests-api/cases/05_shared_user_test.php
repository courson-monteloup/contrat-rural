<?php
declare(strict_types=1);

/**
 * user='' est le chemin par défaut réellement emprunté par les utilisateurs
 * (contrat_rural.html envoie ?user=${state.ui.userName||''} quand aucun nom
 * n'est choisi), c'est la ligne dans laquelle data/state.json a été migré, et
 * c'est la seule dont le label est calculé ('Partagé') plutôt que recopié tel
 * quel — pourtant aucun test ne l'exerçait avant ce fichier.
 *
 * Regroupe aussi quelques branches de contrat inchangées mais jusqu'ici non
 * testées : méthode HTTP non supportée (405), payload trop gros (413),
 * OPTIONS (204), et copy avec 'to' vide (400).
 */

t("POST puis GET avec user='' fait un aller-retour correct", function () {
    $c = api();
    $body = json_encode(['items' => [['id' => 'partage']], 'parametres' => ['taux_tva_defaut' => 20]]);

    $post = $c->postState('', $body);
    assert_status($post, 200);
    assert_true($post['json']['ok'] ?? false);
    $rev = $post['json']['rev'];
    assert_eq(md5($body), $rev);

    $get = $c->getState('');
    assert_status($get, 200);
    assert_eq($body, $get['raw']);
    assert_eq($rev, $get['headers']['x-state-rev'] ?? null);
});

t("après ce POST, action=list contient une entrée user='' avec label='Partagé'", function () {
    $c = api();
    // Garantit qu'un état existe pour user='' au moment du list (indépendant
    // de l'ordre d'exécution des scénarios de ce fichier).
    $c->postState('', json_encode(['items' => [], 'parametres' => []]));

    $resp = $c->list();
    assert_status($resp, 200);

    $entree = null;
    foreach ($resp['json'] as $item) {
        if (($item['user'] ?? null) === '') {
            $entree = $item;
            break;
        }
    }
    assert_true($entree !== null, "aucune entrée avec user='' dans action=list");
    assert_eq('Partagé', $entree['label'] ?? null);
});

t('méthode HTTP non supportée (DELETE) contre ?user=X → 405', function () {
    $c = api();
    $resp = $c->rawRequest('DELETE', ['user' => unique_marker('methode')], null);
    assert_status($resp, 405);
});

t('POST avec un corps de plus de 500000 octets → 413', function () {
    $c = api();
    $enorme = str_repeat('a', 500001);
    $resp = $c->rawRequest('POST', ['user' => unique_marker('trop_gros')], $enorme);
    assert_status($resp, 413);
});

t('requête OPTIONS → 204', function () {
    $c = api();
    $resp = $c->rawRequest('OPTIONS', ['user' => unique_marker('options')], null);
    assert_status($resp, 204);
});

t("copy avec 'to' vide → 400", function () {
    $c = api();
    $from = unique_marker('copy_vide_from');
    $c->postState($from, json_encode(['items' => [], 'parametres' => []]));
    $resp = $c->rawRequest('POST', ['action' => 'copy', 'from' => $from, 'to' => ''], '');
    assert_status($resp, 400);
});
