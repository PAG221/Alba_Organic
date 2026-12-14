<?php
declare(strict_types=1);

/**
 * Connexion sécurisée à MySQL via PDO (requêtes préparées).
 * Renseignez vos identifiants de production ci-dessous.
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'alba_organic');
define('DB_USER', 'alba');
define('DB_PASS', 'alba_dev_pwd');
define('DB_CHARSET', 'utf8mb4');

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            if (defined('DEV_MODE') && DEV_MODE) {
                throw $e;
            }
            http_response_code(503);
            exit('Le site est momentanément indisponible. Merci de réessayer dans quelques instants.');
        }
    }
    return $pdo;
}
