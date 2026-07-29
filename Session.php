<?php
namespace App\Core;

/**
 * Session Manager
 * Mengelola session dengan aman
 * 
 * @package ServiceBengkel\Core
 */
class Session
{
    private static bool $started = false;

    /**
     * Memulai session dengan konfigurasi keamanan
     */
    public static function start(): void
    {
        if (self::$started) {
            return;
        }

        if (session_status() === PHP_SESSION_NONE) {
            $config = require __DIR__ . '/../../config/session.php';

            // Set session cookie parameters untuk keamanan
            session_set_cookie_params([
                'lifetime' => $config['lifetime'],
                'path'     => '/',
                'domain'   => '',
                'secure'   => $config['secure'],
                'httponly' => $config['httponly'],
                'samesite' => $config['samesite'],
            ]);

            session_start();
        }

        self::$started = true;

        // Regenerasi session ID untuk mencegah session fixation
        if (!self::get('_initialized')) {
            self::regenerate();
            self::set('_initialized', true);
        }
    }

    /**
     * Set nilai session
     */
    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    /**
     * Get nilai session
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Hapus nilai session
     */
    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Cek apakah user sudah login
     */
    public static function isLoggedIn(): bool
    {
        return self::get('user_id') !== null && self::get('role') !== null;
    }

    /**
     * Cek role user
     */
    public static function hasRole(string|array $roles): bool
    {
        $userRole = self::get('role');
        if (is_array($roles)) {
            return in_array($userRole, $roles, true);
        }
        return $userRole === $roles;
    }

    /**
     * Regenerasi session ID
     */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /**
     * Destroy session (logout)
     */
    public static function destroy(): void
    {
        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();
        self::$started = false;
    }

    /**
     * Set flash message (bertahan untuk 1 request)
     */
    public static function setFlash(string $type, string $message): void
    {
        $_SESSION['_flash'][$type] = $message;
    }

    /**
     * Get dan hapus flash message
     */
    public static function getFlash(): array
    {
        $flash = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $flash;
    }

    /**
     * Set toast notification
     */
    public static function toast(string $message, string $type = 'success'): void
    {
        self::set('_toast', ['message' => $message, 'type' => $type]);
    }

    /**
     * Get toast
     */
    public static function getToast(): ?array
    {
        $toast = self::get('_toast');
        self::remove('_toast');
        return $toast;
    }
}

