<?php
/**
 * Sert une pièce jointe (photo, devis) aux seuls comptes connectés au portail.
 * uploads/ est fermé à tout accès direct (uploads/.htaccess) : avant, un lien
 * copié vers un devis s'ouvrait sans connexion.
 */
require_once __DIR__ . '/../../portail/api/lib/auth.php';
bootSession();
requireLogin();
// La session n'est plus modifiée : on libère son verrou pour que les vignettes
// d'une fiche se chargent en parallèle.
session_write_close();

$dir  = realpath(__DIR__ . '/../uploads');
$name = basename((string)($_GET['name'] ?? ''));
if ($name === '' || $name[0] === '.' || $dir === false) { http_response_code(404); exit; }

$real = realpath($dir . DIRECTORY_SEPARATOR . $name);
if ($real === false || strpos($real, $dir . DIRECTORY_SEPARATOR) !== 0 || !is_file($real)) {
    http_response_code(404); exit;
}
$types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
          'gif' => 'image/gif', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];
$ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));
if (!isset($types[$ext])) { http_response_code(404); exit; }

header('Content-Type: ' . $types[$ext]);
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($real));
header('Content-Disposition: inline; filename="' . str_replace(['"', "\r", "\n"], '', $name) . '"');
header('Cache-Control: private, max-age=3600');
readfile($real);
