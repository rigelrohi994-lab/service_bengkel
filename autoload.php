<?php
/**
 * Autoloader - Sistem Informasi Bengkel
 * 
 * Menggunakan PSR-4 autoloading sederhana
 * 
 * @package ServiceBengkel
 */

spl_autoload_register(function (string $class) {
    // Prefix namespace
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../src/';

    // Cek apakah class menggunakan prefix App\
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    // Dapatkan relative class name
    $relativeClass = substr($class, $len);

    // Convert namespace ke file path
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    // Load file jika ada
    if (file_exists($file)) {
        require $file;
    }
});

/**
 * Load environment variables dari file .env
 */
function loadEnvironment(): void
{
    $envFile = __DIR__ . '/../.env';
    
    if (!file_exists($envFile)) {
        return; // Gunakan default dari config
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        // Skip komentar
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        // Parse key=value
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Hapus kutip jika ada
            if (strlen($value) > 1 && in_array($value[0], ['"', "'"]) && $value[0] === $value[-1]) {
                $value = substr($value, 1, -1);
            }

            // Set environment variable
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
    }
}

/**
 * Inisialisasi aplikasi
 */
function initApp(): void
{
    // Load environment
    loadEnvironment();

    // Set timezone
    $timezone = getenv('APP_TIMEZONE') ?: 'Asia/Jakarta';
    date_default_timezone_set($timezone);

    // Set error reporting
    $debug = filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN);
    if ($debug) {
        error_reporting(E_ALL);
        ini_set('display_errors', '1');
    } else {
        error_reporting(0);
        ini_set('display_errors', '0');
    }

    // Set default charset
    ini_set('default_charset', 'UTF-8');

    // Security headers
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// Inisialisasi aplikasi
initApp();

