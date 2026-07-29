<?php
namespace App\Helpers;

use App\Core\Session;

/**
 * Auth Helper
 * Helper untuk autentikasi dan otorisasi
 * 
 * @package ServiceBengkel\Helpers
 */
class AuthHelper
{
    /**
     * Cek apakah user sudah login
     */
    public static function check(): bool
    {
        return Session::isLoggedIn();
    }

    /**
     * Cek role user dan redirect jika tidak sesuai
     */
    public static function requireRole(string|array $roles): void
    {
        if (!self::check()) {
            Session::setFlash('error', 'Silakan login terlebih dahulu.');
            header("Location: " . BASE_URL . "/login.php");
            exit();
        }

        if (!Session::hasRole($roles)) {
            Session::setFlash('error', 'Anda tidak memiliki akses ke halaman ini.');
            
            // Redirect ke dashboard sesuai role
            $role = Session::get('role');
            $dashboards = [
                'admin'     => BASE_URL . '/admin/dashboard.php',
                'kasir'     => BASE_URL . '/kasir/dashboard.php',
                'pelanggan' => BASE_URL . '/pelanggan/dashboard.php',
            ];
            
            $redirect = $dashboards[$role] ?? BASE_URL . '/login.php';
            header("Location: {$redirect}");
            exit();
        }
    }

    /**
     * Get user data yang sudah login
     */
    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        return [
            'id'       => Session::get('user_id'),
            'username' => Session::get('username'),
            'nama'     => Session::get('nama'),
            'role'     => Session::get('role'),
        ];
    }

    /**
     * Hash password
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT, ['cost' => 12]);
    }

    /**
     * Verify password
     */
    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}
