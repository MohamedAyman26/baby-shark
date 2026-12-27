<?php

declare(strict_types=1);

namespace App\Core;

final class Url
{
    private string $baseUrl;
    private string $basePath;
    private Lang $lang;

    public function __construct(string $baseUrl, Lang $lang)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $parsedPath = parse_url($this->baseUrl, PHP_URL_PATH);
        $this->basePath = is_string($parsedPath) ? rtrim($parsedPath, '/') : '';
        $this->lang = $lang;
    }

    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function to(string $path = ''): string
    {
        $trimmed = ltrim($path, '/');
        if ($trimmed === '') {
            return $this->baseUrl . '/';
        }

        return $this->baseUrl . '/' . $trimmed;
    }

    public function localized(string $path = '', ?string $locale = null): string
    {
        $target = $locale !== null && Lang::isSupported($locale) ? $locale : $this->lang->locale();
        $trimmed = ltrim($path, '/');

        if ($trimmed === '') {
            return $this->baseUrl . '/' . $target . '/';
        }

        return $this->baseUrl . '/' . $target . '/' . $trimmed;
    }

    public function switchLocale(string $currentPath, string $targetLocale): string
    {
        $locale = Lang::isSupported($targetLocale) ? $targetLocale : 'en';
        $path = '/' . ltrim($currentPath, '/');

        if (preg_match('#^/(en|ar)(/.*)?$#', $path, $matches) === 1) {
            $suffix = $matches[2] ?? '/';
            return $this->baseUrl . '/' . $locale . ($suffix === '' ? '/' : $suffix);
        }

        return $this->localized($path, $locale);
    }

    public function asset(string $path): string
    {
        return $this->to('assets/' . ltrim($path, '/'));
    }
}
