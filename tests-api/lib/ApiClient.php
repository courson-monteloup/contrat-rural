<?php
declare(strict_types=1);

/**
 * Client HTTP minimaliste pour la suite de tests boîte noire de api/state.php.
 * Ne connaît RIEN de l'implémentation interne : uniquement le contrat HTTP
 * (query string, header X-Base-Rev, header X-State-Rev en retour).
 * La session portail est simulée par le stub tests-api/stubs/portail/api/lib/auth.php :
 * $compte = null → requêtes sans session ; $csrf = null → écritures sans jeton.
 */
final class ApiClient {
    private string $baseUrl;
    private ?string $compte;
    private ?string $csrf;

    public function __construct(string $baseUrl, ?string $compte = '1', ?string $csrf = 'csrf-test') {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->compte = $compte;
        $this->csrf = $csrf;
    }

    public function getState(string $user): array {
        return $this->request('GET', ['user' => $user], null);
    }

    /**
     * $baseRev : révision sur laquelle on écrit ('' = version à créer, envoyé
     * « none »). null = révision courante relue juste avant (écriture légitime) ;
     * pour tester l'absence d'en-tête, passer par rawRequest().
     */
    public function postState(string $user, string $rawBody, ?string $baseRev = null): array {
        if ($baseRev === null) {
            $baseRev = $this->getState($user)['headers']['x-state-rev'] ?? '';
        }
        $headers = ['X-Base-Rev: ' . ($baseRev === '' ? 'none' : $baseRev)];
        return $this->request('POST', ['user' => $user], $rawBody, $headers);
    }

    public function list(): array {
        return $this->request('GET', ['action' => 'list'], null);
    }

    public function copy(string $from, string $to): array {
        return $this->request('POST', ['action' => 'copy', 'from' => $from, 'to' => $to], '');
    }

    /**
     * Accès générique au contrat HTTP, pour les scénarios que les méthodes
     * dédiées ci-dessus ne couvrent pas (méthode HTTP arbitraire, OPTIONS,
     * corps brut de taille contrôlée, requête sans passer par ?user=...).
     */
    public function rawRequest(string $method, array $query, ?string $rawBody = null, array $extraHeaders = []): array {
        return $this->request($method, $query, $rawBody, $extraHeaders);
    }

    /** Taux communs à toutes les versions (api/parametres.php). */
    public function getParametres(): array {
        return $this->request('GET', [], null, [], 'parametres.php');
    }

    public function postParametres(string $rawBody, string $method = 'POST'): array {
        return $this->request($method, [], $rawBody, [], 'parametres.php');
    }

    private function request(string $method, array $query, ?string $rawBody, array $extraHeaders = [], string $script = 'state.php'): array {
        $url = $this->baseUrl . '/api/' . $script . '?' . http_build_query($query);
        $headers = [];
        if ($this->compte !== null) $headers[] = 'X-Test-Compte: ' . $this->compte;
        if ($this->csrf !== null)   $headers[] = 'X-CSRF-Token: ' . $this->csrf;
        $headers = array_merge($headers, $extraHeaders);

        $responseHeaders = [];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HEADERFUNCTION => function ($curl, $headerLine) use (&$responseHeaders) {
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return strlen($headerLine);
            },
        ]);
        if ($rawBody !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $rawBody);
        }

        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            throw new RuntimeException("Requête HTTP échouée ($method $url): $err");
        }
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

        $decoded = json_decode($raw, true);
        return [
            'status'  => $status,
            'headers' => $responseHeaders,
            'raw'     => $raw,
            'json'    => is_array($decoded) ? $decoded : null,
        ];
    }
}
