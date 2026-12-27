<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private string $method;
    private string $rawPath;
    private string $path;
    /** @var array<string, mixed> */
    private array $query;
    /** @var array<string, mixed> */
    private array $post;
    /** @var array<string, string> */
    private array $headers;
    /** @var array<string, mixed> */
    private array $server;

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, string> $headers
     * @param array<string, mixed> $server
     * @param array<string, mixed> $files
     */
    public function __construct(
        string $method,
        string $rawUri,
        string $basePath = '',
        array $query = [],
        array $post = [],
        array $headers = [],
        array $server = [],
        private array $files = []
    ) {
        $this->method = strtoupper($method);
        $parsedPath = parse_url($rawUri, PHP_URL_PATH);
        $this->rawPath = is_string($parsedPath) && $parsedPath !== '' ? $parsedPath : '/';
        $this->path = self::normalizePath($this->rawPath, $basePath);
        $this->query = $query;
        $this->post = $post;
        $this->headers = array_change_key_case($headers, CASE_LOWER);
        $this->server = $server;
    }

    public static function fromGlobals(string $basePath = ''): self
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (is_string($value) && str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = $value;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE']) && is_string($_SERVER['CONTENT_TYPE'])) {
            $headers['content-type'] = $_SERVER['CONTENT_TYPE'];
        }

        return new self(
            (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            (string) ($_SERVER['REQUEST_URI'] ?? '/'),
            $basePath,
            $_GET,
            $_POST,
            $headers,
            $_SERVER,
            $_FILES
        );
    }

    private static function normalizePath(string $rawPath, string $basePath): string
    {
        $path = rawurldecode($rawPath);
        $path = preg_replace('#/+#', '/', $path) ?? '/';

        $base = rtrim($basePath, '/');
        if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
            $path = substr($path, strlen($base));
        }

        // If Apache exposed /public prefix internally or directly, normalize it away.
        if ($path === '/public' || str_starts_with($path, '/public/')) {
            $path = substr($path, 7);
        }

        if ($path === '/index.php') {
            $path = '/';
        } elseif (str_starts_with($path, '/index.php/')) {
            $path = substr($path, 10);
        }

        if ($path === '' || $path[0] !== '/') {
            $path = '/' . $path;
        }

        return $path;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function rawPath(): string
    {
        return $this->rawPath;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function queryAll(): array
    {
        return $this->query;
    }

    /**
     * @return array<string, mixed>
     */
    public function postAll(): array
    {
        return $this->post;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    /**
     * Uploaded files of one field, always as a list.
     *
     * @return list<array{name: string, tmp_name: string, size: int, error: int}>
     */
    public function files(string $key): array
    {
        $entry = $this->files[$key] ?? null;
        if (!is_array($entry) || !isset($entry['error'])) {
            return [];
        }
        if (!is_array($entry['error'])) {
            return [$entry];
        }
        $files = [];
        foreach (array_keys($entry['error']) as $index) {
            $files[] = [
                'name' => (string) $entry['name'][$index],
                'tmp_name' => (string) $entry['tmp_name'][$index],
                'size' => (int) $entry['size'][$index],
                'error' => (int) $entry['error'][$index],
            ];
        }

        return $files;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '');
    }

    public function userAgent(): string
    {
        return (string) ($this->server['HTTP_USER_AGENT'] ?? '');
    }

    public function isHttps(): bool
    {
        $https = strtolower((string) ($this->server['HTTPS'] ?? ''));
        if ($https === 'on' || $https === '1') {
            return true;
        }

        $forwardedProto = strtolower((string) ($this->headers['x-forwarded-proto'] ?? ''));
        return $forwardedProto === 'https';
    }

    public function expectsJson(): bool
    {
        $accept = strtolower((string) ($this->headers['accept'] ?? ''));
        return str_contains($accept, 'application/json');
    }
}
