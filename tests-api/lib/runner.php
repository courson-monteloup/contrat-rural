<?php
declare(strict_types=1);

/**
 * Micro-runner : chaque fichier de tests-api/cases/*.php appelle t('description', fn)
 * pour chaque scénario. t() exécute immédiatement, capture les échecs
 * (assertions ou exceptions inattendues) et continue avec le scénario suivant.
 */

$GLOBALS['__test_results'] = [];
$GLOBALS['__test_current_file'] = '';

function t(string $description, callable $fn): void {
    $file = $GLOBALS['__test_current_file'];
    try {
        $fn();
        $GLOBALS['__test_results'][] = ['ok' => true, 'file' => $file, 'description' => $description];
        fwrite(STDOUT, "  OK    $description\n");
    } catch (Throwable $e) {
        $GLOBALS['__test_results'][] = [
            'ok' => false,
            'file' => $file,
            'description' => $description,
            'error' => $e->getMessage(),
        ];
        fwrite(STDOUT, "  FAIL  $description\n        " . $e->getMessage() . "\n");
    }
}

/** Chaîne aléatoire courte pour garantir l'unicité des données créées par les tests. */
function unique_marker(string $prefix = 'test'): string {
    return $prefix . '_' . bin2hex(random_bytes(6));
}
