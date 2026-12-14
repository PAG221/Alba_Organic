<?php
declare(strict_types=1);

/**
 * Configuration générale ALBA ORGANIC.
 * BASE_URL : chemin d'accès au site depuis la racine du domaine.
 * Détecté automatiquement (racine du domaine OU sous-dossier).
 * Pour forcer manuellement, remplacez la détection par exemple :
 * define('BASE_URL', '/mon-dossier/');
 */
$albaDetected = '';
if (!empty($_SERVER['DOCUMENT_ROOT'])) {
    $albaDocRoot = rtrim(str_replace('\\', '/', (string)(realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT'])), '/');
    $albaRoot = str_replace('\\', '/', dirname(__DIR__));
    if ($albaDocRoot !== '' && str_starts_with($albaRoot, $albaDocRoot)) {
        $albaDetected = rtrim(substr($albaRoot, strlen($albaDocRoot)), '/');
    }
}
define('BASE_URL', $albaDetected . '/');
define('SITE_NAME', 'ALBA ORGANIC');
define('SITE_TAGLINE', 'Révélez votre beauté naturellement');

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . '/assets/uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);

define('DEV_MODE', false);

date_default_timezone_set('Africa/Dakar');
