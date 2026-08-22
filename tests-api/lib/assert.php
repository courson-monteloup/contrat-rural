<?php
declare(strict_types=1);

/**
 * Helpers d'assertion minimalistes pour le runner de tests boîte noire.
 * Chaque échec lève une exception, capturée et rapportée par tests-api/run.php.
 */

final class AssertionFailed extends RuntimeException {}

function assert_true(bool $cond, string $msg = 'Attendu vrai'): void {
    if (!$cond) {
        throw new AssertionFailed($msg);
    }
}

function assert_false(bool $cond, string $msg = 'Attendu faux'): void {
    assert_true(!$cond, $msg);
}

function assert_eq($expected, $actual, string $msg = ''): void {
    if ($expected !== $actual) {
        $prefix = $msg !== '' ? $msg . ' — ' : '';
        throw new AssertionFailed(
            $prefix . 'attendu=' . var_export($expected, true) . ' obtenu=' . var_export($actual, true)
        );
    }
}

function assert_status(array $resp, int $expected, string $msg = ''): void {
    $prefix = $msg !== '' ? $msg . ' — ' : '';
    assert_eq($expected, $resp['status'], $prefix . 'statut HTTP inattendu (corps reçu: ' . $resp['raw'] . ')');
}

function assert_has_key(array $arr, string $key, string $msg = ''): void {
    $prefix = $msg !== '' ? $msg . ' — ' : '';
    assert_true(array_key_exists($key, $arr), $prefix . "clé '$key' absente de " . json_encode($arr, JSON_UNESCAPED_UNICODE));
}
