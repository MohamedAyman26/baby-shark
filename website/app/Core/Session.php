<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    private const FLASH_KEY = '_flash';
    private const FLASH_NEW_KEY = '_flash_new';

    /** @var array<string, mixed> */
    private array $config;
    private string $cookiePath;
    private bool $isHttps;
    private bool $started = false;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config = [], string $cookiePath = '/', bool $isHttps = false)
    {
        $this->config = $config;
        $this->cookiePath = $cookiePath === '' ? '/' : $cookiePath;
        $this->isHttps = $isHttps;
    }

    public function start(): void
    {
        if ($this->started || session_status() === PHP_SESSION_ACTIVE) {
            $this->started = true;
            return;
        }

        $name = (string) ($this->config['name'] ?? 'babyshark_session');
        $lifetime = (int) ($this->config['lifetime'] ?? 7200);
        $sameSite = (string) ($this->config['samesite'] ?? 'Lax');
        $secureSetting = $this->config['secure'] ?? 'auto';
        $savePath = $this->config['save_path'] ?? null;

        $secure = match ($secureSetting) {
            true => true,
            false => false,
            default => $this->isHttps,
        };

        if (is_string($savePath) && $savePath !== '') {
            if (!is_dir($savePath)) {
                @mkdir($savePath, 0750, true);
            }
            if (is_dir($savePath) && is_writable($savePath)) {
                session_save_path($savePath);
            }
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.gc_maxlifetime', (string) $lifetime);

        session_name($name);
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => $this->cookiePath,
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => $sameSite,
        ]);

        session_start();
        $this->started = true;

        $now = time();
        $lastActivity = $_SESSION['_last_activity'] ?? null;
        if (is_int($lastActivity) && $lifetime > 0 && ($now - $lastActivity) > $lifetime) {
            $this->destroy();
            session_start();
            $this->started = true;
        }
        $_SESSION['_last_activity'] = $now;

        // Rotate flash buckets once per request.
        $_SESSION[self::FLASH_KEY] = is_array($_SESSION[self::FLASH_NEW_KEY] ?? null)
            ? $_SESSION[self::FLASH_NEW_KEY]
            : [];
        $_SESSION[self::FLASH_NEW_KEY] = [];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    public function has(string $key): bool
    {
        $this->start();
        return array_key_exists($key, $_SESSION);
    }

    public function remove(string $key): void
    {
        $this->start();
        unset($_SESSION[$key]);
    }

    public function flash(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[self::FLASH_NEW_KEY][$key] = $value;
    }

    public function getFlash(string $key, mixed $default = null): mixed
    {
        $this->start();
        return $_SESSION[self::FLASH_KEY][$key] ?? $default;
    }

    public function regenerate(bool $deleteOld = true): void
    {
        $this->start();
        session_regenerate_id($deleteOld);
    }

    public function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        $params = session_get_cookie_params();
        if (!headers_sent()) {
            setcookie((string) session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?? '/',
                'domain' => $params['domain'] ?? '',
                'secure' => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => (string) ($params['samesite'] ?? 'Lax'),
            ]);
        }

        session_destroy();
        $this->started = false;
    }
}
