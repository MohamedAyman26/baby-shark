<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Lang;
use App\Core\Url;

/** Head information shared by the simple public pages. */
final class Seo
{
    /**
     * @param array<string, mixed> $siteSettings
     * @param array<string, mixed>|null $jsonLd
     * @return array<string, mixed>
     */
    public static function page(
        Lang $lang,
        Url $url,
        array $siteSettings,
        string $path,
        string $title,
        string $description,
        ?string $image = null,
        ?array $jsonLd = null
    ): array {
        return [
            'title' => $title . ' — ' . $lang->get('site_name'),
            'description' => $description,
            'canonical' => $url->localized($path, $lang->locale()),
            'hreflang_en' => $url->localized($path, 'en'),
            'hreflang_ar' => $url->localized($path, 'ar'),
            'og_image' => $image ?? $url->asset('img/og-default.jpg'),
            'og_type' => 'website',
            'noindex' => $siteSettings['seo_noindex'],
            'json_ld' => $jsonLd,
        ];
    }
}
