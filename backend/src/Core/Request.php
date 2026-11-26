<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Wraps the incoming HTTP request (method, path, JSON body, headers).
 */
final class Request
{
    public string $method;
    public string $path;
    private array $body;
    private array $query;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->path   = self::resolvePath();
        $this->query  = $_GET;

        $raw = file_get_contents('php://input') ?: '';
        $decoded = json_decode($raw, true);
        $this->body = is_array($decoded) ? $decoded : $_POST;
    }

    /**
     * Compute the request path relative to the app's public/ directory, so
     * the API works whether it is hosted at the domain root or in a
     * subfolder (e.g. /ekinamba/backend/public).
     */
    private static function resolvePath(): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $script = $_SERVER['SCRIPT_NAME'] ?? '';

        // Only strip a base path when served through a front controller
        // (SCRIPT_NAME ends in index.php), e.g. /ekinamba/backend/public/index.php.
        // Under `php -S host:port index.php`, SCRIPT_NAME is the request path,
        // so we must not strip anything.
        if (basename($script) === 'index.php') {
            $scriptDir = str_replace('\\', '/', dirname($script));
            if ($scriptDir !== '' && $scriptDir !== '/' && strpos($uri, $scriptDir) === 0) {
                $uri = substr($uri, strlen($scriptDir));
            }
        }

        $uri = '/' . trim($uri, '/');
        return $uri === '' ? '/' : $uri;
    }

    public function input(string $key, $default = null)
    {
        return $this->body[$key] ?? $default;
    }

    public function all(): array
    {
        return $this->body;
    }

    public function query(string $key, $default = null)
    {
        return $this->query[$key] ?? $default;
    }

    public function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        // Some Apache setups strip Authorization; fall back to getallheaders.
        if ($header === '' && function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if (strcasecmp($name, 'Authorization') === 0) {
                    $header = $value;
                    break;
                }
            }
        }

        if (preg_match('/Bearer\s+(.+)/i', $header, $m)) {
            return trim($m[1]);
        }
        return null;
    }
}
