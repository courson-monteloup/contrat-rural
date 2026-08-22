<?php
declare(strict_types=1);

/**
 * Client HTTP minimaliste pour la suite de tests boîte noire de api/state.php.
 * Ne connaît RIEN de l'implémentation interne : uniquement le contrat HTTP
 * (query string, header X-Token, header X-Base-Rev, header X-State-Rev en retour).
 */
final class ApiClient {
    private string $baseUrl;
    private string $token;

    public function __construct(string $baseUrl, string $token) {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->token = $token;
    }

    public function getState(string $user): array {
        return $this->request('GET', ['user' => $user], null);
    }

    public function postState(string $user, string $rawBody, ?string $baseRev = null): array {
        $headers = [];
        if ($baseRev !== null) {
            $headers[] = 'X-Base-Rev: ' . $baseRev;
        }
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

    private function request(string $method, array $query, ?string $rawBody, array $extraHeaders = []): array {
        $url = $this->baseUrl . '/api/state.php?' . http_build_query($query);
        $headers = array_merge(['X-Token: ' . $this->token], $extraHeaders);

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
