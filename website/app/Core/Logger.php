<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Logger
{
    private string $logDir;

    public function __construct(string $logDir)
    {
        $this->logDir = rtrim($logDir, '/\\');
    }

    /**
     * @param array<string, mixed> $context
     */
    public function log(string $level, string $message, array $context = []): void
    {
        if (!is_dir($this->logDir)) {
            @mkdir($this->logDir, 0750, true);
        }

        $date = gmdate('Y-m-d');
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $levelUpper = strtoupper($level);

        $line = sprintf('[%s] [%s] %s', $timestamp, $levelUpper, $message);
        if ($context !== []) {
            $encoded = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($encoded !== false) {
                $line .= ' ' . $encoded;
            }
        }
        $line .= PHP_EOL;

        $file = $this->logDir . '/app-' . $date . '.log';
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    public function registerHandlers(bool $isProduction): void
    {
        error_reporting(E_ALL);
        ini_set('log_errors', '1');
        ini_set('display_errors', $isProduction ? '0' : '1');
        ini_set('display_startup_errors', $isProduction ? '0' : '1');

        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }

            $this->error('PHP error', [
                'severity' => $severity,
                'message' => $message,
                'file' => $file,
                'line' => $line,
            ]);

            // Prevent leaking warnings/notices in production output.
            return true;
        });

        set_exception_handler(function (Throwable $exception) use ($isProduction): void {
            $this->error('Uncaught exception', [
                'type' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/html; charset=UTF-8');
            }

            if ($isProduction) {
                echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Error</title></head><body><h1>Something went wrong</h1><p>Please try again later.</p></body></html>';
                return;
            }

            $safeMessage = htmlspecialchars($exception->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $safeType = htmlspecialchars($exception::class, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Application Error</title></head><body><h1>' . $safeType . '</h1><p>' . $safeMessage . '</p></body></html>';
        });
    }
}
