<?php
/**
 * Amorçage commun (web + CLI) : constantes, config, autoload, fuseau, erreurs.
 * La session et les en-têtes HTTP sont gérés par App\Core\Http::boot() (web uniquement).
 */
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('PUBLIC_PATH', BASE_PATH . '/public');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('UPLOAD_PATH', PUBLIC_PATH . '/uploads/products');

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = APP_PATH . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require APP_PATH . '/Core/helpers.php';

$configFile = $GLOBALS['__config_file'] ?? BASE_PATH . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit("Configuration absente : copiez config/config.example.php en config/config.php.\n");
}
App\Core\Config::load(require $configFile);

// Garde-fou : jamais de mode debug en production (affichage des exceptions).
if (App\Core\Config::get('app.env') === 'production' && App\Core\Config::get('app.debug')) {
    App\Core\Config::set('app.debug', false);
}

date_default_timezone_set((string) App\Core\Config::get('app.timezone', 'Africa/Libreville'));
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', App\Core\Config::get('app.debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');
