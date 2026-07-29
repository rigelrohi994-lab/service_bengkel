<?php
/**
 * Konfigurasi Aplikasi
 * 
 * @package ServiceBengkel
 * @author  Senior Full-Stack Developer
 */

return [
    'name'  => 'Sistem Informasi Bengkel Variasi & Modifikasi',
    'env'   => getenv('APP_ENV') ?: 'production',
    'debug' => (bool)(getenv('APP_DEBUG') ?: false),
    'url'   => 'http://localhost/service_bengkel',
    'timezone' => 'Asia/Jakarta',
    'locale'   => 'id_ID',
];

