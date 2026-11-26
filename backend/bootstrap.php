<?php
/**
 * E-KINAMBA — bootstrap.
 * Loads config, registers a PSR-4-ish autoloader for src/, sets up error
 * handling. Required by both the API front controller and the admin app.
 */

declare(strict_types=1);

define('EK_ROOT', __DIR__);

// --- Config ---
$GLOBALS['ek_config'] = require EK_ROOT . '/config/config.php';

date_default_timezone_set($GLOBALS['ek_config']['app']['timezone'] ?? 'UTC');

if (!empty($GLOBALS['ek_config']['app']['debug'])) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
}

// --- Autoloader: App\Xxx\Yyy -> src/Xxx/Yyy.php ---
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $path = EK_ROOT . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

/**
 * Convenience accessor for config values using dot notation.
 */
function ek_config(string $key, $default = null)
{
    $parts = explode('.', $key);
    $value = $GLOBALS['ek_config'];
    foreach ($parts as $part) {
        if (is_array($value) && array_key_exists($part, $value)) {
            $value = $value[$part];
        } else {
            return $default;
        }
    }
    return $value;
}
