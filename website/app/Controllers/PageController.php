<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Url;
use App\Core\View;
use App\Repositories\PageRepository;
use App\Repositories\SettingsRepository;
use App\Services\ImageUrl;
use App\Services\RequestForm;
use App\Services\Seo;

final class PageController
{
    /** Pages that are only text edited in the admin panel. */
    public const TEXT_PAGES = ['about', 'cancellation', 'privacy', 'terms'];

    /** Photo shown with each city experience; each one was taken at the place it illustrates. */
    private const EXPERIENCE_PHOTOS = [
        'hurghada/marina' => 'marina-promenade', 'hurghada/el-gouna' => 'gouna-marina', 'hurghada/shopping' => 'dahar',
        'hurghada/restaurants' => 'marina-people', 'hurghada/sightseeing' => 'hurghada-aerial',
        'hurghada/private-tours' => 'marina-boats', 'hurghada/night' => 'marina-dusk',
    ];

    private View $view;
    private Lang $lang;
    private Url $url;
    private SettingsRepository $settings;
    private string $rootDir;

    public function __construct(
        View $view,
        Lang $lang,
        Url $url,
        SettingsRepository $settings,
        string $rootDir,
        private PageRepository $pages,
        private ImageUrl $imageUrl
    ) {
        $this->view = $view;
        $this->lang = $lang;
        $this->url = $url;
        $this->settings = $settings;
        $this->rootDir = $rootDir;
    }

    public function text(Request $request, string $slug): Response
    {
        $page = $this->pages->find($slug, $this->lang->locale());
        if ($page === null) {
            return $this->notFound($request);
        }

        return $this->render('pages/text', $slug, $page['title'], $page['description'], ['page' => $page]);
    }

    public function faq(Request $request): Response
    {
        $faqs = $this->pages->faqs($this->lang->locale());
        $schema = $faqs === [] ? null : [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn (array $faq): array => [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
            ], $faqs),
        ];

        return $this->render('pages/faq', 'faq', $this->lang->get('faq_title'), $this->lang->get('faq_lead'), ['faqs' => $faqs], null, $schema);
    }

    public function contact(Request $request): Response
    {
        return $this->render('pages/contact', 'contact', $this->lang->get('contact_title'), $this->lang->get('contact_lead'));
    }

    public function transfersHotels(Request $request): Response
    {
        return $this->render(
            'pages/transfers-hotels',
            'transfers-hotels',
            $this->lang->get('nav_transfers_hotels'),
            $this->lang->get('services_lead'),
            ['services' => RequestForm::SERVICES, 'hotels' => $this->pages->hotels($this->lang->locale())],
            'photos/resort-beach'
        );
    }

    public function hurghada(Request $request): Response
    {
        $experiences = array_map(
            fn (array $page): array => $page + ['photo' => $this->experiencePhoto($page['slug'])],
            $this->pages->experiences($this->lang->locale())
        );

        return $this->render(
            'pages/hurghada',
            'hurghada',
            $this->lang->get('hurghada_title'),
            $this->lang->get('hurghada_lead'),
            ['experiences' => $experiences],
            'photos/hurghada-aerial'
        );
    }

    /** @param array<string, string> $params */
    public function experience(Request $request, array $params): Response
    {
        $page = $this->pages->find('hurghada/' . $params['slug'], $this->lang->locale());
        if ($page === null) {
            return $this->notFound($request);
        }
        $photo = $this->experiencePhoto($page['slug']);

        return $this->render('pages/experience', $page['slug'], $page['title'], $page['description'], [
            'page' => $page,
            'photo' => $photo,
        ], $photo['path'] ?? null);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed>|null $schema
     */
    private function render(
        string $template,
        string $path,
        string $title,
        string $description,
        array $data = [],
        ?string $photo = null,
        ?array $schema = null
    ): Response {
        $siteSettings = $this->settings->publicContext($this->lang->locale());
        $image = $photo !== null ? $this->imageUrl->resolve($photo, 960) : null;

        return Response::html($this->view->render($template, $data + [
            'title' => $title,
            'lead' => $description,
            'siteSettings' => $siteSettings,
            'seo' => Seo::page($this->lang, $this->url, $siteSettings, $path, $title, $description, $image, $schema),
        ]));
    }

    /** @return array{path: string, alt: string}|null */
    private function experiencePhoto(string $slug): ?array
    {
        $key = self::EXPERIENCE_PHOTOS[$slug] ?? null;
        $photo = $key !== null ? ($this->photos()[$key] ?? null) : null;

        return $photo === null ? null : ['path' => 'photos/' . $key, 'alt' => (string) $photo[$this->lang->locale()]];
    }

    /** @return array<string, array<string, string>> */
    private function photos(): array
    {
        return (require $this->rootDir . '/database/content/images.php')['photos'];
    }

    public function photoCredits(Request $request): Response
    {
        $credits = array_map(fn (array $photo): array => [
            'description' => $photo[$this->lang->locale()],
            'by' => $photo['by'],
            'license' => $photo['license'],
            'source' => str_starts_with($photo['source'], 'https://') ? $photo['source'] : '',
        ], array_values($this->photos()));

        return $this->render(
            'pages/photo-credits',
            'photo-credits',
            $this->lang->get('photo_credits_title'),
            $this->lang->get('photo_credits_lead'),
            ['credits' => $credits]
        );
    }

    public function notFound(Request $request): Response
    {
        $locale = $this->lang->locale();
        $siteSettings = $this->settings->publicContext($locale);

        $seo = [
            'title' => '404 — ' . $this->lang->get('not_found_title'),
            'description' => $this->lang->get('not_found_message'),
            'canonical' => '',
            'hreflang_en' => '',
            'hreflang_ar' => '',
            'og_type' => 'website',
            'noindex' => true,
        ];

        $html = $this->view->render('errors/404', [
            'request' => $request,
            'seo' => $seo,
            'siteSettings' => $siteSettings,
        ]);

        return Response::html($html, 404);
    }
}
