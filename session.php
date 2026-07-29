<?php
/**
 * Konfigurasi Session & Security
 * 
 * @package ServiceBengkel
 * @author  Senior Full-Stack Developer
 */

return [
    'lifetime'    => 3600,       // 1 jam dalam detik
    'secure'      => false,      // true jika HTTPS
    'httponly'    => true,       // Tidak bisa diakses via JS
    'samesite'    => 'Strict',   // Strict, Lax, atau None
    'gc_maxlifetime' => 7200,    // Session cleanup
];

