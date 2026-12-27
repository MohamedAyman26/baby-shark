<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Url;
use App\Repositories\PageRepository;
use App\Repositories\SettingsRepository;
use PDO;

/** robots.txt and sitemap.xml, built from what is published right now. */
final class SitemapController
{
    private const FIXED_PATHS = ['', 'trips', 'transfers-hotels', 'hurghada', 'faq', 'contact'];

    public function __construct(
        private PDO $pdo,
        private Url $url,
        private PageRepository $pages,
        private SettingsRepository $settings
    ) {
    }

    /**
     * Hidden sites stay crawlable on purpose: search engines must open a page to read its noindex tag.
     */
    public function robots(Request $request): Response
    {
        $lines = ['User-agent: *'];
        foreach (['admin', 'en/book/', 'ar/book/', 'en/booking/', 'ar/booking/', 'en/api/', 'ar/api/'] as $path) {
            $lines[] = 'Disallow: ' . (string) parse_url($this->url->to($path), PHP_URL_PATH);
        }
        if (!$this->settings->publicContext('en')['seo_noindex']) {
            $lines[] = '';
            $lines[] = 'Sitemap: ' . $this->url->to('sitemap.xml');
        }

        return Response::html(implode("\n", $lines) . "\n")->withHeader('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap(Request $request): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($this->paths() as $path) {
            $links = '';
            foreach (['en' => 'en', 'ar' => 'ar', 'x-default' => 'en'] as $hreflang => $locale) {
                $links .= '<xhtml:link rel="alternate" hreflang="' . $hreflang . '" href="' . $this->address($path, $locale) . '"/>';
            }
            foreach (['en', 'ar'] as $locale) {
                $xml .= '<url><loc>' . $this->address($path, $locale) . '</loc>' . $links . "</url>\n";
            }
        }

        return Response::html($xml . "</urlset>\n")->withHeader('Content-Type', 'application/xml; charset=UTF-8');
    }

    /** @return list<string> */
    private function paths(): array
    {
        $slugs = fn (string $sql, string $prefix): array => array_map(
            static fn (string $slug): string => $prefix . $slug,
            $this->pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN)
        );

        return array_merge(
            self::FIXED_PATHS,
            $slugs('SELECT slug FROM categories WHERE is_active = 1 ORDER BY sort_order, id', 'category/'),
            $slugs('SELECT slug FROM trips WHERE is_active = 1 AND archived_at IS NULL ORDER BY id', 'trips/'),
            $this->pages->publishedSlugs()
        );
    }

    private function address(string $path, string $locale): string
    {
        return htmlspecialchars($this->url->localized($path, $locale), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
