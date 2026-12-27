<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;

final class Lang
{
    /** @var list<string> */
    private const SUPPORTED = ['en', 'ar'];

    private string $langDir;
    private string $locale;
    /** @var array<string, array<string, string>> */
    private array $loaded = [];

    public function __construct(string $langDir, string $defaultLocale = 'en')
    {
        $this->langDir = rtrim($langDir, '/\\');
        $this->locale = self::isSupported($defaultLocale) ? $defaultLocale : 'en';
        $this->load($this->locale);
    }

    /**
     * @return list<string>
     */
    public static function supported(): array
    {
        return self::SUPPORTED;
    }

    public static function isSupported(string $locale): bool
    {
        return in_array($locale, self::SUPPORTED, true);
    }

    public function setLocale(string $locale): void
    {
        if (!self::isSupported($locale)) {
            throw new InvalidArgumentException('Unsupported locale: ' . $locale);
        }

        $this->locale = $locale;
        $this->load($locale);
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function alternateLocale(): string
    {
        return $this->locale === 'ar' ? 'en' : 'ar';
    }

    public function dir(): string
    {
        return $this->locale === 'ar' ? 'rtl' : 'ltr';
    }

    public function isRtl(): bool
    {
        return $this->locale === 'ar';
    }

    /**
     * @param array<string, string|int|float> $replace
     */
    public function get(string $key, array $replace = []): string
    {
        $this->load($this->locale);
        $line = $this->loaded[$this->locale][$key] ?? $key;

        foreach ($replace as $placeholder => $value) {
            $line = str_replace(':' . $placeholder, (string) $value, $line);
        }

        return $line;
    }

    private function load(string $locale): void
    {
        if (isset($this->loaded[$locale])) {
            return;
        }

        $file = $this->langDir . '/' . $locale . '.php';
        if (!is_file($file)) {
            $this->loaded[$locale] = [];
            return;
        }

        /** @var mixed $data */
        $data = require $file;
        $this->loaded[$locale] = is_array($data) ? $data : [];
    }
}
