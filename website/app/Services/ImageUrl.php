<?php

declare(strict_types=1);

namespace App\Services;

final class ImageUrl
{
    /** @var list<int> */
    private const ALLOWED_WIDTHS = [480, 960, 1600];

    private \App\Core\Url $url;

    public function __construct(\App\Core\Url $url)
    {
        $this->url = $url;
    }

    public function resolve(string $storedPath, int $width = 960): string
    {
        $targetWidth = self::normalizeWidth($width);
        $clean = self::cleanPath($storedPath);
        if ($clean === '') {
            return '';
        }

        // Admin-uploaded images live under uploads/ with -480/-960/-1600.webp suffixes.
        if (str_starts_with($clean, 'uploads/')) {
            if (preg_match('/-\d+\.webp$/i', $clean) === 1 || str_ends_with(strtolower($clean), '.webp')) {
                return $this->url->to($clean);
            }
            return $this->url->to($clean . '-' . $targetWidth . '.webp');
        }

        // Seeded stock photos stored as 'photos/{key}' -> assets/img/photos/{key}-{w}.webp
        if (str_starts_with($clean, 'photos/')) {
            $base = preg_replace('/-\d+\.webp$/i', '', $clean) ?? $clean;
            $base = preg_replace('/\.webp$/i', '', $base) ?? $base;
            return $this->url->asset('img/' . $base . '-' . $targetWidth . '.webp');
        }

        // Explicit assets/ relative paths (e.g., assets/img/logo-320.webp)
        if (str_starts_with($clean, 'assets/')) {
            $rel = substr($clean, 7);
            if (str_ends_with(strtolower($rel), '.webp') || str_ends_with(strtolower($rel), '.png')) {
                return $this->url->asset($rel);
            }
            return $this->url->asset($rel . '-' . $targetWidth . '.webp');
        }

        // Bare photo key fallback (e.g., 'day-boats')
        $base = preg_replace('/-\d+\.webp$/i', '', $clean) ?? $clean;
        $base = preg_replace('/\.webp$/i', '', $base) ?? $base;
        return $this->url->asset('img/photos/' . $base . '-' . $targetWidth . '.webp');
    }

    public function srcset(string $storedPath): string
    {
        $parts = [];
        foreach (self::ALLOWED_WIDTHS as $w) {
            $resolved = $this->resolve($storedPath, $w);
            if ($resolved !== '') {
                $parts[] = $resolved . ' ' . $w . 'w';
            }
        }

        return implode(', ', $parts);
    }

    /**
     * @return array{src: string, srcset: string, width: int, height: int}
     */
    public function responsive(string $storedPath, int $defaultWidth = 960): array
    {
        $w = self::normalizeWidth($defaultWidth);
        return [
            'src' => $this->resolve($storedPath, $w),
            'srcset' => $this->srcset($storedPath),
            'width' => $w,
            'height' => (int) round($w * 2 / 3),
        ];
    }

    private static function normalizeWidth(int $width): int
    {
        if (in_array($width, self::ALLOWED_WIDTHS, true)) {
            return $width;
        }
        if ($width <= 480) {
            return 480;
        }
        if ($width <= 960) {
            return 960;
        }
        return 1600;
    }

    private static function cleanPath(string $path): string
    {
        $normalized = str_replace('\\', '/', trim($path));
        $normalized = preg_replace('#/+#', '/', $normalized) ?? $normalized;
        $normalized = ltrim($normalized, '/');

        if ($normalized === '' || str_contains($normalized, '..') || str_contains($normalized, "\0")) {
            return '';
        }

        return $normalized;
    }
}
