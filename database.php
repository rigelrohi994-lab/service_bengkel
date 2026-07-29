<?php
/**
 * Konfigurasi Database
 * Menggunakan PDO dengan koneksi singleton yang aman
 * 
 * @package ServiceBengkel
 * @author  Senior Full-Stack Developer
 */

return [
    'host'     => getenv('DB_HOST') ?: 'localhost',
    'dbname'   => getenv('DB_NAME') ?: 'service_bengkel',
    'username' => getenv('DB_USER') ?: 'root',
    'password' => getenv('DB_PASS') ?: '',
    'charset'  => 'utf8mb4',
    'options'  => [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_CASE               => PDO::CASE_NATURAL,
    ],
];

