<?php
declare(strict_types=1);

/**
 * Bootstrap de l'application CRUD PHP Avancé
 * Initialise la session sécurisée, l'autoloader PSR-4, la configuration et la base de données.
 */

// 1. Démarrage sécurisé de la session
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// 2. Constantes globales de configuration
defined('APP_NAME')      || define('APP_NAME', 'Gestion Académique & RH — CRUD PHP Avancé');
defined('APP_VERSION')   || define('APP_VERSION', '2.0.0');
defined('BASE_PATH')     || define('BASE_PATH', dirname(__DIR__));
defined('UPLOAD_DIR')    || define('UPLOAD_DIR', BASE_PATH . '/uploads/');
defined('MAX_FILE_SIZE') || define('MAX_FILE_SIZE', 3 * 1024 * 1024); // 3 Mo max

// Paramètres Base de Données (surchargeables via variables d'environnement)
defined('DB_HOST')    || define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
defined('DB_PORT')    || define('DB_PORT', getenv('DB_PORT') ?: '3306');
defined('DB_NAME')    || define('DB_NAME', getenv('DB_NAME') ?: 'tp_php');
defined('DB_USER')    || define('DB_USER', getenv('DB_USER') ?: 'root');
defined('DB_PASS')    || define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
defined('DB_CHARSET') || define('DB_CHARSET', 'utf8mb4');

// 3. Chargement de l'autoloader Composer s'il est présent
$composerAutoload = BASE_PATH . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require_once $composerAutoload;
}

// 4. Autoloader PSR-4 natif de secours (fonctionne même sans `composer install`)
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    $baseDir = BASE_PATH . '/app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

// 5. Chargement des fonctions utilitaires globales (Helpers)
require_once BASE_PATH . '/app/Core/Helpers.php';
