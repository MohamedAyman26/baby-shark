<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class SettingsRepository
{
    private PDO $pdo;
    /** @var array<string, array{value: mixed, is_public: bool}>|null */
    private ?array $cache = null;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function clearCache(): void
    {
        $this->cache = null;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $this->load();
        $result = [];
        foreach ($this->cache ?? [] as $key => $meta) {
            $result[$key] = $meta['value'];
        }
        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function publicAll(): array
    {
        $this->load();
        $result = [];
        foreach ($this->cache ?? [] as $key => $meta) {
            if ($meta['is_public']) {
                $result[$key] = $meta['value'];
            }
        }
        return $result;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->load();
        return $this->cache[$key]['value'] ?? $default;
    }

    public function getString(string $key, string $default = ''): string
    {
        $val = $this->get($key, $default);
        return is_scalar($val) ? trim((string) $val) : $default;
    }

    public function getBool(string $key, bool $default = false): bool
    {
        $val = $this->get($key, null);
        if ($val === null) {
            return $default;
        }
        return (bool) $val;
    }

    public function getFloat(string $key, float $default = 0.0): float
    {
        $val = $this->get($key, null);
        return is_numeric($val) ? (float) $val : $default;
    }

    public function globalPriceMultiplier(): float
    {
        $val = $this->getFloat('global_price_multiplier', 2.0);
        return $val > 0 ? $val : 2.0;
    }

    public function whatsappHref(string $message = ''): ?string
    {
        $raw = $this->getString('whatsapp_number', '');
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return null;
        }

        $href = 'https://wa.me/' . $digits;
        if (trim($message) !== '') {
            $href .= '?text=' . rawurlencode(trim($message));
        }

        return $href;
    }

    /**
     * Explicit public allow-list for layout/footer/contact rendering.
     *
     * @return array{
     *   whatsapp_number: string,
     *   whatsapp_href: ?string,
     *   contact_email: string,
     *   contact_address: string,
     *   social_facebook: string,
     *   social_instagram: string,
     *   social_tiktok: string,
     *   license_info: string,
     *   cancellation_cutoff_text: string,
     *   hero_title: string,
     *   hero_text: string,
     *   seo_noindex: bool
     * }
     */
    public function publicContext(string $locale): array
    {
        $suffix = $locale === 'ar' ? '_ar' : '_en';

        return [
            'whatsapp_number' => $this->getString('whatsapp_number', ''),
            'whatsapp_href' => $this->whatsappHref(),
            'contact_email' => $this->getString('contact_email', ''),
            'contact_address' => $this->getString('contact_address' . $suffix, ''),
            'social_facebook' => self::safeExternalUrl($this->getString('social_facebook', '')),
            'social_instagram' => self::safeExternalUrl($this->getString('social_instagram', '')),
            'social_tiktok' => self::safeExternalUrl($this->getString('social_tiktok', '')),
            'license_info' => $this->getString('license_info' . $suffix, ''),
            'cancellation_cutoff_text' => $this->getString('cancellation_cutoff_text' . $suffix, ''),
            'hero_title' => $this->getString('home_hero_title' . $suffix, ''),
            'hero_text' => $this->getString('home_hero_text' . $suffix, ''),
            'seo_noindex' => $this->getBool('seo_noindex', true),
        ];
    }

    private function load(): void
    {
        if ($this->cache !== null) {
            return;
        }

        $rows = $this->pdo
            ->query('SELECT setting_key, setting_value, value_type, is_public FROM settings')
            ->fetchAll(PDO::FETCH_ASSOC);

        $cache = [];
        foreach ($rows as $row) {
            $key = (string) $row['setting_key'];
            $raw = $row['setting_value'];
            $type = (string) $row['value_type'];
            $isPublic = (int) $row['is_public'] === 1;

            $value = match ($type) {
                'int' => is_numeric($raw) ? (int) $raw : 0,
                'float' => is_numeric($raw) ? (float) $raw : 0.0,
                'bool' => in_array(strtolower(trim((string) ($raw ?? ''))), ['1', 'true', 'yes', 'on'], true),
                'json' => is_string($raw) ? (json_decode($raw, true) ?? null) : null,
                default => (string) ($raw ?? ''),
            };

            $cache[$key] = [
                'value' => $value,
                'is_public' => $isPublic,
            ];
        }

        $this->cache = $cache;
    }

    private static function safeExternalUrl(string $url): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }
        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        return ($scheme === 'https' || $scheme === 'http') ? $trimmed : '';
    }
}
