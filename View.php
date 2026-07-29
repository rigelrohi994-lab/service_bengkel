<?php
namespace App\Core;

/**
 * View Renderer
 * Bertanggung jawab untuk me-render template views
 * 
 * @package ServiceBengkel\Core
 */
class View
{
    private static array $sharedData = [];

    /**
     * Share data ke semua view
     */
    public static function share(string $key, mixed $value): void
    {
        self::$sharedData[$key] = $value;
    }

    /**
     * Render view dengan data
     *
     * @param string $view Path relatif dari folder views (tanpa .php)
     * @param array  $data Data yang akan diekstrak ke view
     * @param string $layout Layout yang digunakan (opsional)
     */
    public static function render(string $view, array $data = [], ?string $layout = null): void
    {
        // Extract shared data
        extract(self::$sharedData);
        
        // Extract view-specific data
        extract($data);

        // Start output buffering
        ob_start();

        // Include view file
        $viewPath = __DIR__ . "/../../views/{$view}.php";
        if (!file_exists($viewPath)) {
            throw new \RuntimeException("View tidak ditemukan: {$view}");
        }
        require $viewPath;

        // Get content
        $content = ob_get_clean();

        // Render dengan layout jika ada
        if ($layout) {
            $layoutPath = __DIR__ . "/../../views/layouts/{$layout}.php";
            if (!file_exists($layoutPath)) {
                throw new \RuntimeException("Layout tidak ditemukan: {$layout}");
            }
            require $layoutPath;
        } else {
            echo $content;
        }
    }

    /**
     * Render partial view (tanpa layout)
     */
    public static function partial(string $view, array $data = []): string
    {
        extract(self::$sharedData);
        extract($data);

        ob_start();
        $viewPath = __DIR__ . "/../../views/{$view}.php";
        if (file_exists($viewPath)) {
            require $viewPath;
        }
        return ob_get_clean();
    }

    /**
     * Escape HTML output
     */
    public static function esc(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Format number ke format Indonesia
     */
    public static function formatCurrency(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    /**
     * Format date ke format Indonesia
     */
    public static function formatDate(string $date, string $format = 'd M Y H:i'): string
    {
        $timestamp = strtotime($date);
        $months = [
            'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
        ];
        
        $formatted = date($format, $timestamp);
        return str_replace(
            ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            $months,
            $formatted
        );
    }
}
