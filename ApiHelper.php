<?php
namespace App\Helpers;

/**
 * API Helper
 * Helper untuk standardisasi response API, autentikasi token, dan utilitas
 * 
 * @package ServiceBengkel\Helpers
 */
class ApiHelper
{
    /**
     * Standard JSON response sukses
     */
    public static function jsonSuccess(mixed $data = null, string $message = 'Sukses', int $statusCode = 200): void
    {
        self::sendJson([
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], $statusCode);
    }

    /**
     * Standard JSON response error
     */
    public static function jsonError(string $message = 'Terjadi kesalahan', int $statusCode = 400, mixed $errors = null): void
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        self::sendJson($response, $statusCode);
    }

    /**
     * Standard JSON response pagination
     */
    public static function jsonPaginated(array $paginatedData, string $message = 'Sukses'): void
    {
        self::sendJson([
            'success'     => true,
            'message'     => $message,
            'data'        => $paginatedData['data'],
            'pagination'  => [
                'currentPage' => $paginatedData['currentPage'],
                'perPage'     => $paginatedData['perPage'],
                'total'       => $paginatedData['total'],
                'totalPages'  => $paginatedData['totalPages'],
                'hasPrev'     => $paginatedData['hasPrev'],
                'hasNext'     => $paginatedData['hasNext'],
            ],
        ]);
    }

    /**
     * Kirim JSON response dan exit
     */
    private static function sendJson(array $data, int $statusCode): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }

    /**
     * Generate API token sederhana (berbasis random)
     */
    public static function generateToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Hash token untuk penyimpanan (bcrypt)
     */
    public static function hashToken(string $token): string
    {
        return password_hash($token, PASSWORD_DEFAULT, ['cost' => 10]);
    }

    /**
     * Verify token
     */
    public static function verifyToken(string $token, string $hash): bool
    {
        return password_verify($token, $hash);
    }

    /**
     * Get bearer token dari header Authorization
     */
    public static function getBearerToken(): ?string
    {
        $headers = self::getAuthorizationHeader();
        if (!$headers) return null;

        if (preg_match('/Bearer\s(\S+)/', $headers, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Get Authorization header (mendukung berbagai server)
     */
    private static function getAuthorizationHeader(): ?string
    {
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            return $_SERVER['HTTP_AUTHORIZATION'];
        }

        if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }

        if (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            if (isset($headers['Authorization'])) {
                return $headers['Authorization'];
            }
        }

        return null;
    }

    /**
     * Get JSON body dari request
     */
    public static function getJsonBody(): array
    {
        $body = file_get_contents('php://input');
        $data = json_decode($body, true);
        return is_array($data) ? $data : [];
    }

    /**
     * Parse query params untuk filter/pagination
     */
    public static function parseQueryParams(): array
    {
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = max(1, min(100, (int)($_GET['per_page'] ?? 10)));

        $filters = [];
        foreach ($_GET as $key => $value) {
            if (!in_array($key, ['page', 'per_page', 'token', 'route'])) {
                $filters[$key] = $value;
            }
        }

        return [
            'page'    => $page,
            'perPage' => $perPage,
            'filters' => $filters,
        ];
    }

    /**
     * Set CORS headers dari konfigurasi
     */
    public static function setCorsHeaders(): void
    {
        $config = require __DIR__ . '/../../config/security.php';
        $cors = $config['cors'];

        header("Access-Control-Allow-Origin: " . implode(', ', $cors['allowed_origins']));
        header("Access-Control-Allow-Methods: " . implode(', ', $cors['allowed_methods']));
        header("Access-Control-Allow-Headers: " . implode(', ', $cors['allowed_headers']));
        header("Access-Control-Max-Age: " . $cors['max_age']);

        // Handle preflight OPTIONS request
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
    }

    /**
     * Validasi input berdasarkan aturan sederhana
     */
    public static function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleSet) {
            $ruleList = explode('|', $ruleSet);
            $value = $data[$field] ?? null;

            foreach ($ruleList as $rule) {
                $params = [];
                if (strpos($rule, ':') !== false) {
                    [$rule, $paramStr] = explode(':', $rule, 2);
                    $params = explode(',', $paramStr);
                }

                switch ($rule) {
                    case 'required':
                        if ($value === null || (is_string($value) && trim($value) === '')) {
                            $errors[$field][] = "{$field} wajib diisi.";
                        }
                        break;

                    case 'numeric':
                        if ($value !== null && $value !== '' && !is_numeric($value)) {
                            $errors[$field][] = "{$field} harus berupa angka.";
                        }
                        break;

                    case 'integer':
                        if ($value !== null && $value !== '' && !ctype_digit((string)$value)) {
                            $errors[$field][] = "{$field} harus berupa bilangan bulat.";
                        }
                        break;

                    case 'email':
                        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field][] = "Format {$field} tidak valid.";
                        }
                        break;

                    case 'min':
                        $min = (int)$params[0];
                        if (is_numeric($value) && (float)$value < $min) {
                            $errors[$field][] = "{$field} minimal {$min}.";
                        }
                        break;

                    case 'max':
                        $max = (int)$params[0];
                        if (is_numeric($value) && (float)$value > $max) {
                            $errors[$field][] = "{$field} maksimal {$max}.";
                        }
                        break;

                    case 'min_length':
                        $minLen = (int)$params[0];
                        if (is_string($value) && strlen(trim($value)) < $minLen) {
                            $errors[$field][] = "{$field} minimal {$minLen} karakter.";
                        }
                        break;

                    case 'max_length':
                        $maxLen = (int)$params[0];
                        if (is_string($value) && strlen($value) > $maxLen) {
                            $errors[$field][] = "{$field} maksimal {$maxLen} karakter.";
                        }
                        break;

                    case 'in':
                        $allowed = $params;
                        if ($value !== null && !in_array($value, $allowed)) {
                            $errors[$field][] = "Nilai {$field} tidak valid.";
                        }
                        break;
                }
            }
        }

        return $errors;
    }

    /**
     * Log aktivitas API
     */
    public static function logApi(string $method, string $uri, int $statusCode): void
    {
        $log = sprintf(
            "[%s] %s %s -> %d, IP: %s, User-Agent: %s" . PHP_EOL,
            date('Y-m-d H:i:s'),
            $method,
            $uri,
            $statusCode,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        );

        $logDir = __DIR__ . '/../../api/logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        file_put_contents(
            $logDir . '/api-' . date('Y-m-d') . '.log',
            $log,
            FILE_APPEND | LOCK_EX
        );
    }
}

