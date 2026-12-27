<?php

declare(strict_types=1);

namespace App\Core {
    use RuntimeException;

    final class View
    {
        private string $viewsDir;
        /** @var array<string, mixed> */
        private array $shared = [];

        public function __construct(string $viewsDir)
        {
            $resolved = realpath($viewsDir);
            if ($resolved === false) {
                throw new RuntimeException('Views directory not found.');
            }
            $this->viewsDir = $resolved;
        }

        public function share(string $key, mixed $value): void
        {
            $this->shared[$key] = $value;
        }

        public static function e(mixed $value): string
        {
            return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        /**
         * @param array<string, mixed> $data
         */
        public function render(string $template, array $data = []): string
        {
            $cleanTemplate = ltrim(str_replace(['..', '\\'], ['', '/'], $template), '/');
            if (!str_ends_with($cleanTemplate, '.php')) {
                $cleanTemplate .= '.php';
            }

            $file = realpath($this->viewsDir . '/' . $cleanTemplate);
            if ($file === false || !str_starts_with($file, $this->viewsDir . DIRECTORY_SEPARATOR) || !is_file($file)) {
                throw new RuntimeException('View template not found: ' . $cleanTemplate);
            }

            $vars = array_merge($this->shared, $data);

            ob_start();
            try {
                (static function (string $__viewFile, array $__vars): void {
                    extract($__vars, EXTR_SKIP);
                    require $__viewFile;
                })($file, $vars);
            } catch (\Throwable $e) {
                ob_end_clean();
                throw $e;
            }

            return (string) ob_get_clean();
        }
    }
}

namespace {
    if (!function_exists('e')) {
        function e(mixed $value): string
        {
            return \App\Core\View::e($value);
        }
    }
}
