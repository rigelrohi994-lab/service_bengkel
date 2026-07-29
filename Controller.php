<?php
namespace App\Core;

/**
 * Base Controller
 * Semua controller akan mewarisi class ini
 * 
 * @package ServiceBengkel\Core
 */
abstract class Controller
{
    protected Database $db;
    protected Session $session;
    protected View $view;

    public function __construct()
    {
        $this->db     = Database::getInstance();
        $this->session = new Session();
        $this->view   = new View();
    }

    /**
     * Redirect ke URL tertentu
     */
    protected function redirect(string $url): void
    {
        header("Location: {$url}");
        exit();
    }

    /**
     * Redirect back
     */
    protected function redirectBack(): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? BASE_URL;
        $this->redirect($referer);
    }

    /**
     * Return JSON response
     */
    protected function jsonResponse(mixed $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }

    /**
     * Validasi CSRF Token
     */
    protected function validateCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['_token'] ?? '';
            if (!hash_equals(Session::get('_token'), $token)) {
                throw new \RuntimeException('CSRF token tidak valid.');
            }
        }
    }

    /**
     * Generate CSRF Token
     */
    protected function generateCsrf(): string
    {
        $token = bin2hex(random_bytes(32));
        Session::set('_token', $token);
        return $token;
    }
}
