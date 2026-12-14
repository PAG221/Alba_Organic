<?php
declare(strict_types=1);

/**
 * Configuration générale ALBA ORGANIC.
 * BASE_URL : chemin d'accès au site depuis la racine du domaine.
 * '/' si le site est déployé à la racine, '/alba/' si dans un sous-dossier.
 */
define('BASE_URL', '/');
define('SITE_NAME', 'ALBA ORGANIC');
define('SITE_TAGLINE', 'Révélez votre beauté naturellement');

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . '/assets/uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);

define('DEV_MODE', false);

date_default_timezone_set('Africa/Dakar');
