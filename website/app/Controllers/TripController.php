<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Url;
use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\TripRepository;
use App\Services\BookingInput;
use App\Services\ImageUrl;
use App\Services\TripFormOptions;

final class TripController
{
    private const PER_PAGE = 12;

    private View $view;
    private Lang $lang;
    private Url $url;
    private TripRepository $trips;
    private CategoryRepository $categories;
    private SettingsRepository $settings;
    private ImageUrl $imageUrl;
    private TripFormOptions $formOptions;

    public function __construct(
        View $view,
        Lang $lang,
        Url $url,
        TripRepository $trips,
        CategoryRepository $categories,
        SettingsRepository $settings,
        ImageUrl $imageUrl,
        TripFormOptions $formOptions,
        private PageController $pages
    ) {
        $this->view = $view;
        $this->lang = $lang;
        $this->url = $url;
        $this->trips = $trips;
        $this->categories = $categories;
        $this->settings = $settings;
        $this->imageUrl = $imageUrl;
        $this->formOptions = $formOptions;
    }

    public function index(Request $request): Response
    {
        return $this->renderListing($request, null);
    }

    /**
     * @param array<string, string> $params
     */
    public function category(Request $request, array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $locale = $this->lang->locale();
        $category = $this->categories->findBySlug($slug, $locale);

        if ($category === null) {
            return $this->renderNotFound($request);
        }

        return $this->renderListing($request, $category);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $locale = $this->lang->locale();
        $trip = $this->trips->findBySlug($slug, $locale);

        if ($trip === null) {
            return $this->renderNotFound($request);
        }

        $siteSettings = $this->settings->publicContext($locale);
        $similar = $this->trips->getSimilar((int) $trip['id'], (int) $trip['category_id'], $locale, 3);

        $audienceParam = $request->query('audience', '');
        $selectedAudience = is_string($audienceParam) && in_array($audienceParam, ['egyptian', 'foreign_arab'], true)
            ? $audienceParam
            : '';

        $hasSplitAudience = $trip['audience_scope'] === 'split';
        $isNeedsReview = ($trip['price_status'] ?? 'ready') === 'needs_review';

        // Prices that depend on nationality are listed only after the visitor has chosen one.
        $listedOptions = array_values(array_filter(
            $isNeedsReview ? [] : $trip['options'],
            static fn (array $option): bool => !$hasSplitAudience
                || ($selectedAudience !== '' && in_array($option['audience'], [$selectedAudience, 'all'], true))
        ));

        $formOptions = $this->formOptions->forTrip($trip, $locale);
        $calculatorInput = TripFormOptions::withDefaults(
            BookingInput::normalize(['audience' => $selectedAudience]),
            $formOptions,
            []
        );

        // Build clean JSON-LD (no fake ratings, no cost data, no price when needs_review).
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'TouristTrip',
            'name' => $trip['name'],
            'description' => $trip['summary'],
            'url' => $this->url->localized('trips/' . $trip['slug'], $locale),
            'provider' => [
                '@type' => 'TravelAgency',
                'name' => $this->lang->get('site_name'),
                'url' => $this->url->localized('', $locale),
            ],
        ];
        if (is_array($trip['cover_image'])) {
            $jsonLd['image'] = $this->imageUrl->resolve($trip['cover_image']['file_path'], 960);
        }
        if (!$isNeedsReview && $trip['from_prices'] !== []) {
            $offers = [];
            foreach ($trip['from_prices'] as $fp) {
                $offers[] = [
                    '@type' => 'Offer',
                    'priceCurrency' => $fp['currency'],
                    'price' => $fp['amount'],
                    'url' => $this->url->localized('trips/' . $trip['slug'], $locale),
                ];
            }
            $jsonLd['offers'] = count($offers) === 1 ? $offers[0] : $offers;
        }

        $ogImage = is_array($trip['cover_image'])
            ? $this->imageUrl->resolve($trip['cover_image']['file_path'], 960)
            : $this->imageUrl->resolve('photos/day-boats', 960);

        $seo = [
            'title' => $trip['name'] . ' — ' . $this->lang->get('site_name'),
            'description' => $trip['summary'],
            'canonical' => $this->url->localized('trips/' . $trip['slug'], $locale),
            'hreflang_en' => $this->url->localized('trips/' . $trip['slug'], 'en'),
            'hreflang_ar' => $this->url->localized('trips/' . $trip['slug'], 'ar'),
            'og_image' => $ogImage,
            'og_type' => 'website',
            'noindex' => $siteSettings['seo_noindex'],
            'json_ld' => $jsonLd,
        ];

        $bookUrl = $this->url->localized('book/' . $trip['slug'], $locale);
        $quoteUrl = $this->url->localized('quote/' . $trip['slug'], $locale);

        $html = $this->view->render('trips/show', [
            'request' => $request,
            'seo' => $seo,
            'trip' => $trip,
            'similarTrips' => $similar,
            'selectedAudience' => $selectedAudience,
            'hasSplitAudience' => $hasSplitAudience,
            'listedOptions' => $listedOptions,
            'formOptions' => $formOptions,
            'calculatorInput' => $calculatorInput,
            'quoteApiUrl' => $this->url->localized('api/trips/' . $trip['slug'] . '/quote', $locale),
            'isNeedsReview' => $isNeedsReview,
            'bookUrl' => $bookUrl,
            'quoteUrl' => $quoteUrl,
            'siteSettings' => $siteSettings,
            'loadGalleryJs' => true,
        ]);

        return Response::html($html, 200);
    }

    /**
     * @param array{id: int, slug: string, name: string, description: string, sort_order: int, trip_count: int}|null $activeCategory
     */
    private function renderListing(Request $request, ?array $activeCategory): Response
    {
        $locale = $this->lang->locale();
        $siteSettings = $this->settings->publicContext($locale);
        $categories = $this->categories->allActive($locale);

        $rawFilters = $request->queryAll();
        if ($activeCategory !== null) {
            $rawFilters['category'] = $activeCategory['slug'];
        }

        $pageParam = $request->query('page', '1');
        $page = is_scalar($pageParam) && ctype_digit((string) $pageParam) ? max(1, (int) $pageParam) : 1;

        $listing = $this->trips->list($locale, $rawFilters, $page, self::PER_PAGE);
        $filters = $listing['filters'];

        $tiers = $this->trips->availableTiers();
        $currencies = $this->trips->availableCurrencies();

        $basePath = $activeCategory !== null
            ? 'category/' . $activeCategory['slug']
            : 'trips';

        $appliedChips = $this->buildFilterChips($filters, $categories, $activeCategory, $basePath, $locale);

        $title = $activeCategory !== null
            ? $activeCategory['name']
            : $this->lang->get('trips_heading');
        $description = $activeCategory !== null && $activeCategory['description'] !== ''
            ? $activeCategory['description']
            : $this->lang->get('trips_meta_description');

        $seoPath = $this->url->localized($basePath, $locale);
        $seo = [
            'title' => $title . ' — ' . $this->lang->get('site_name'),
            'description' => $description,
            'canonical' => $seoPath . ($listing['page'] > 1 ? '?page=' . $listing['page'] : ''),
            'hreflang_en' => $this->url->localized($basePath, 'en'),
            'hreflang_ar' => $this->url->localized($basePath, 'ar'),
            'og_image' => $this->imageUrl->resolve('photos/day-boats', 960),
            'og_type' => 'website',
            'noindex' => $siteSettings['seo_noindex'],
        ];

        $clearAllUrl = $this->url->localized($basePath, $locale);

        $html = $this->view->render('trips/index', [
            'request' => $request,
            'seo' => $seo,
            'pageHeading' => $title,
            'pageLead' => $activeCategory !== null && $activeCategory['description'] !== ''
                ? $activeCategory['description']
                : $this->lang->get('trips_lead'),
            'activeCategory' => $activeCategory,
            'categories' => $categories,
            'tiers' => $tiers,
            'currencies' => $currencies,
            'listing' => $listing,
            'filters' => $filters,
            'appliedChips' => $appliedChips,
            'basePath' => $basePath,
            'formAction' => $this->url->localized($basePath, $locale),
            'clearAllUrl' => $clearAllUrl,
            'todayIso' => date('Y-m-d'),
            'siteSettings' => $siteSettings,
            'loadFilterJs' => true,
        ]);

        return Response::html($html, 200);
    }

    /**
     * @param array<string, string> $filters
     * @param list<array{id: int, slug: string, name: string, description: string, sort_order: int, trip_count: int}> $categories
     * @param array{id: int, slug: string, name: string, description: string, sort_order: int, trip_count: int}|null $activeCategory
     * @return list<array{label: string, remove_url: string}>
     */
    private function buildFilterChips(
        array $filters,
        array $categories,
        ?array $activeCategory,
        string $basePath,
        string $locale
    ): array {
        $chips = [];
        $activeQuery = [];
        foreach ($filters as $k => $v) {
            if ($v === '' || ($k === 'sort' && $v === 'recommended')) {
                continue;
            }
            if ($k === 'category' && $activeCategory !== null) {
                continue;
            }
            $activeQuery[$k] = $v;
        }

        $categoryNames = [];
        foreach ($categories as $cat) {
            $categoryNames[$cat['slug']] = $cat['name'];
        }

        $baseUrl = $this->url->localized($basePath, $locale);
        $makeRemoveUrl = static function (array $keysToRemove) use ($activeQuery, $baseUrl): string {
            $next = $activeQuery;
            foreach ($keysToRemove as $key) {
                unset($next[$key]);
            }
            return $next === [] ? $baseUrl : ($baseUrl . '?' . http_build_query($next));
        };

        if (isset($activeQuery['category'])) {
            $catSlug = $activeQuery['category'];
            $chips[] = [
                'label' => $categoryNames[$catSlug] ?? $catSlug,
                'remove_url' => $makeRemoveUrl(['category']),
            ];
        }
        if (isset($activeQuery['tier'])) {
            $chips[] = [
                'label' => $this->lang->get('tier_' . $activeQuery['tier']),
                'remove_url' => $makeRemoveUrl(['tier']),
            ];
        }
        if (isset($activeQuery['date'])) {
            $chips[] = [
                'label' => $this->lang->get('filter_date') . ': ' . $activeQuery['date'],
                'remove_url' => $makeRemoveUrl(['date', 'weekday']),
            ];
        } elseif (isset($activeQuery['weekday'])) {
            $chips[] = [
                'label' => $this->lang->get('day_' . $activeQuery['weekday']),
                'remove_url' => $makeRemoveUrl(['weekday']),
            ];
        }
        if (isset($activeQuery['audience'])) {
            $chips[] = [
                'label' => $this->lang->get('audience_' . $activeQuery['audience']),
                'remove_url' => $makeRemoveUrl(['audience']),
            ];
        }
        if (isset($activeQuery['currency'])) {
            $chips[] = [
                'label' => $this->lang->get('filter_currency') . ': ' . $activeQuery['currency'],
                'remove_url' => $makeRemoveUrl(['currency', 'min_price', 'max_price', 'sort']),
            ];
        }
        if (isset($activeQuery['min_price'])) {
            $chips[] = [
                'label' => $this->lang->get('filter_min_price') . ': ' . $activeQuery['min_price'],
                'remove_url' => $makeRemoveUrl(['min_price']),
            ];
        }
        if (isset($activeQuery['max_price'])) {
            $chips[] = [
                'label' => $this->lang->get('filter_max_price') . ': ' . $activeQuery['max_price'],
                'remove_url' => $makeRemoveUrl(['max_price']),
            ];
        }
        if (isset($activeQuery['people'])) {
            $chips[] = [
                'label' => $this->lang->get('filter_people') . ': ' . $activeQuery['people'],
                'remove_url' => $makeRemoveUrl(['people']),
            ];
        }
        if (isset($activeQuery['q'])) {
            $chips[] = [
                'label' => '"' . $activeQuery['q'] . '"',
                'remove_url' => $makeRemoveUrl(['q']),
            ];
        }

        return $chips;
    }

    private function renderNotFound(Request $request): Response
    {
        return $this->pages->notFound($request);
    }
}
