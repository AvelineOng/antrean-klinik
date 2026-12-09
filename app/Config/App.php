<?php
namespace App\Config;

class App
{
    /**
     * Asset URL helper
     */
    public static function asset(string $path): string
    {
        return self::baseUrl($path);
    }

    /**
     * Compute base URL with support for subdirectories and virtual hosts
     */
    public static function baseUrl(string $path = ''): string
    {
        $path = '/' . ltrim($path, '/');
        if ($path === '//') {
            $path = '/';
        }

        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $dir = dirname($scriptName);
        if ($dir === '.' || $dir === '/' || $dir === '\\') {
            $base = '';
        } else {
            $base = '/' . trim(str_replace('\\', '/', $dir), '/');
        }

        // If path already starts with base URL, prevent duplicate concatenation
        if (!empty($base) && (str_starts_with($path, $base . '/') || $path === $base)) {
            return $path;
        }

        $result = $base . $path;
        return $result === '' ? '/' : $result;
    }

    /**
     * Render a view wrapped in an optional layout
     */
    public static function view(string $view, array $data = [], ?string $layout = 'main'): void
    {
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0");
            header("Pragma: no-cache");
            header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
        }

        extract($data);
        $viewFile = __DIR__ . '/../Views/' . str_replace('.', '/', $view) . '.php';
        if (!file_exists($viewFile)) {
            throw new \RuntimeException("View file not found: {$viewFile}");
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        // Auto-route internal dashboards to 'admin' layout if default 'main' is passed
        if ($layout === 'main') {
            $internalPrefixes = ['admin/', 'receptionist/', 'doctor/', 'physio/', 'asisten/', 'cashier/', 'patient/'];
            foreach ($internalPrefixes as $prefix) {
                if (str_starts_with($view, $prefix)) {
                    $layout = 'admin';
                    break;
                }
            }

            // Jika pengguna sudah login (resepsionis, admin, dokter, dll.) dan membuka Cek Antrean atau Booking dari sidebar:
            // Pertahankan layout panel ber-sidebar agar staf tidak terlempar keluar dari panel kerjanya.
            if ($layout === 'main' && in_array($view, ['booking/status', 'booking/index'], true) && \App\Services\AuthService::check()) {
                $layout = 'admin';
            }
        }

        if ($layout !== null) {
            $layoutFile = __DIR__ . '/../Views/layouts/' . $layout . '.php';
            if (file_exists($layoutFile)) {
                require $layoutFile;
                return;
            }
        }

        echo $content;
    }

    /**
     * Redirect to internal path or full URL
     */
    public static function redirect(string $path): void
    {
        $url = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'))
            ? $path
            : self::baseUrl($path);

        if (PHP_SAPI !== 'cli') {
            header("Location: {$url}");
            exit;
        }
    }

    /**
     * JSON Response
     */
    public static function json(mixed $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Flash Message Helpers
     */
    public static function setFlash(string $key, string $message): void
    {
        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            @session_start();
        }
        $_SESSION['flash'][$key] = $message;
    }

    public static function getFlash(string $key, ?string $default = null): ?string
    {
        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            @session_start();
        }
        if (isset($_SESSION['flash'][$key])) {
            $msg = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $msg;
        }
        return $default;
    }

    public static function hasFlash(string $key): bool
    {
        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            @session_start();
        }
        return !empty($_SESSION['flash'][$key]);
    }

    /**
     * Get environment variable
     */
    public static function env(string $key, mixed $default = null): mixed
    {
        return $_ENV[$key] ?? getenv($key) ?: $default;
    }
}
