<?php
/**
 * STUB DE TEST — remplace portail/api/lib/auth.php dans le docroot temporaire
 * monté par tests-api/run.sh (jamais déployé). La vraie bibliothèque vit dans
 * le dépôt portail-auth et a sa propre suite ; ici on teste api/state.php.
 *
 * Session simulée par en-têtes HTTP :
 *   X-Test-Compte: <id>         compte connecté (absent → 401, comme une session expirée)
 *   X-Test-Mdp-Temporaire: 1    mot de passe temporaire non changé (→ 403)
 *   X-CSRF-Token: csrf-test     jeton valide pour POST/PATCH/DELETE (sinon 403)
 */

if (!function_exists('respond')) {
    function respond(array $data, int $code = 200): void {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

function bootSession(): void {}

function requireLogin(bool $mdpTemporaireAccepte = false): array {
    $id = $_SERVER['HTTP_X_TEST_COMPTE'] ?? '';
    if ($id === '') {
        respond(['error' => 'Non authentifié'], 401);
    }
    if (!$mdpTemporaireAccepte && ($_SERVER['HTTP_X_TEST_MDP_TEMPORAIRE'] ?? '') === '1') {
        respond(['error' => 'Vous devez changer votre mot de passe avant de continuer',
                 'doit_changer_mot_de_passe' => true], 403);
    }
    return ['id' => (int)$id, 'identifiant' => 'compte' . (int)$id, 'role' => 'elu', 'doit_changer_mot_de_passe' => false];
}

function requireLoginPage(): array { return requireLogin(); }

function verifierCsrfToken(): void {
    if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PATCH', 'DELETE'], true)) {
        return;
    }
    if (($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '') !== 'csrf-test') {
        respond(['error' => 'Jeton CSRF invalide'], 403);
    }
}
