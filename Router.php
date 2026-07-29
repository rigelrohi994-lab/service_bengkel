<?php
namespace App\Core;

/**
 * Router Sederhana
 * Menangani routing URL ke controller yang sesuai
 * 
 * @package ServiceBengkel\Core
 */
class Router
{
    private array $routes = [];
    private array $middlewares = [];

    /**
     * Mendaftarkan route GET
     */
    public function get(string $path, callable|array $handler, array $middlewares = []): void
    {
        $this->addRoute('GET', $path, $handler, $middlewares);
    }

    /**
     * Mendaftarkan route POST
     */
    public function post(string $path, callable|array $handler, array $middlewares = []): void
    {
        $this->addRoute('POST', $path, $handler, $middlewares);
    }

    /**
     * Mendaftarkan route
     */
    private function addRoute(string $method, string $path, callable|array $handler, array $middlewares): void
    {
        $this->routes[] = [
            'method'      => $method,
            'path'        => $path,
            'handler'     => $handler,
            'middlewares' => $middlewares,
        ];
    }

    /**
     * Menambahkan middleware global
     */
    public function addMiddleware(callable $middleware): void
    {
        $this->middlewares[] = $middleware;
    }

    /**
     * Menjalankan router
     */
    public function dispatch(string $method, string $uri): void
    {
        // Parse URI
        $uri = parse_url($uri, PHP_URL_PATH);
        $uri = rtrim($uri, '/') ?: '/';

        // Cari route yang cocok
        foreach ($this->routes as $route) {
            $pattern = $this->convertToRegex($route['path']);

            if ($route['method'] === $method && preg_match($pattern, $uri, $matches)) {
                // Jalankan middleware global
                foreach ($this->middlewares as $middleware) {
                    $middleware();
                }

                // Jalankan middleware route
                foreach ($route['middlewares'] as $middleware) {
                    $middleware();
                }

                // Ambil parameter dari URL
                array_shift($matches);
                $params = array_values(array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY) ?: $matches);

                // Jalankan handler
                if (is_array($route['handler'])) {
                    [$controller, $action] = $route['handler'];
                    $controller = new $controller();
                    call_user_func_array([$controller, $action], $params);
                } else {
                    call_user_func_array($route['handler'], $params);
                }

                return;
            }
        }

        // Route tidak ditemukan
        http_response_code(404);
        require __DIR__ . '/../../views/errors/404.php';
    }

    /**
     * Convert path pattern ke regex
     */
    private function convertToRegex(string $path): string
    {
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }
}

