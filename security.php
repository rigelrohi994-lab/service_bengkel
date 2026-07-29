<?php
/**
 * Konfigurasi Keamanan
 * 
 * @package ServiceBengkel
 */

return [
    // CSRF Protection
    'csrf' => [
        'enabled' => true,
        'token_length' => 32,
        'token_lifetime' => 7200, // 2 jam
    ],

    // Password Policy
    'password' => [
        'min_length' => 8,
        'require_uppercase' => true,
        'require_lowercase' => true,
        'require_number' => true,
        'require_special' => false,
        'hash_cost' => 12,
    ],

    // Rate Limiting (requests per minute)
    'rate_limit' => [
        'enabled' => true,
        'max_requests' => 60,
        'window_minutes' => 1,
    ],

    // Session Security
    'session' => [
        'lifetime' => 3600,
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Strict',
        'regenerate_on_login' => true,
    ],

    // CORS
    'cors' => [
        'allowed_origins' => ['*'],
        'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
        'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With'],
        'max_age' => 86400,
    ],

    // Content Security Policy
    'csp' => [
        'enabled' => false,
        'policy' => "default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; img-src 'self' data:; font-src 'self' https://cdn.jsdelivr.net;",
    ],

    // Upload Security
    'upload' => [
        'max_file_size' => 5 * 1024 * 1024, // 5MB
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'],
        'upload_path' => __DIR__ . '/../uploads',
    ],

    // Input Validation
    'input' => [
        'strip_tags' => true,
        'max_input_length' => 10000,
    ],
];

