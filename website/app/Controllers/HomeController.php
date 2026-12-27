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
use App\Services\ImageUrl;

final class HomeController
{
    private View $view;
    private Lang $lang;
    private Url $url;
    private TripRepository $trips;
    private CategoryRepository $categories;
    private SettingsRepository $settings;
    private ImageUrl $imageUrl;

    public function __construct(
        View $view,
        Lang $lang,
        Url $url,
        TripRepository $trips,
        CategoryRepository $categories,
        SettingsRepository $settings,
        ImageUrl $imageUrl
    ) {
        $this->view = $view;
        $this->lang = $lang;
        $this->url = $url;
        $this->trips = $trips;
        $this->categories = $categories;
        $this->settings = $settings;
        $this->imageUrl = $imageUrl;
    }

    public function index(Request $request): Response
    {
        $locale = $this->lang->locale();
        $siteSettings = $this->settings->publicContext($locale);

        $featured = $this->trips->getFeatured($locale, 6);
        $tierShowcase = $this->trips->getTierShowcase($locale, 5);
        $categories = $this->categories->allActive($locale);
        $testimonials = $this->trips->getApprovedTestimonials($locale, 6);
        $customerPhotos = $this->trips->getApprovedCustomerPhotos($locale, 6);

        $destinations = [
            [
                'key' => 'giftun',
                'photo' => 'photos/island-beach',
                'alt' => $this->lang->get('dest_giftun_alt'),
                'title' => $this->lang->get('dest_giftun_title'),
                'subtitle' => $this->lang->get('dest_giftun_sub'),
                'href' => $this->url->localized('category/sea-islands', $locale),
                'size' => 'wide',
            ],
            [
                'key' => 'el-gouna',
                'photo' => 'photos/gouna-marina',
                'alt' => $this->lang->get('dest_gouna_alt'),
                'title' => $this->lang->get('dest_gouna_title'),
                'subtitle' => $this->lang->get('dest_gouna_sub'),
                'href' => $this->url->localized('trips', $locale) . '?q=' . rawurlencode($locale === 'ar' ? 'الجونة' : 'El Gouna'),
                'size' => 'tall',
            ],
            [
                'key' => 'luxor',
                'photo' => 'photos/hatshepsut',
                'alt' => $this->lang->get('dest_luxor_alt'),
                'title' => $this->lang->get('dest_luxor_title'),
                'subtitle' => $this->lang->get('dest_luxor_sub'),
                'href' => $this->url->localized('trips', $locale) . '?q=' . rawurlencode($locale === 'ar' ? 'الأقصر' : 'Luxor'),
                'size' => 'regular',
            ],
            [
                'key' => 'cairo-giza',
                'photo' => 'photos/giza-pyramids',
                'alt' => $this->lang->get('dest_cairo_alt'),
                'title' => $this->lang->get('dest_cairo_title'),
                'subtitle' => $this->lang->get('dest_cairo_sub'),
                'href' => $this->url->localized('trips', $locale) . '?q=' . rawurlencode($locale === 'ar' ? 'القاهرة' : 'Cairo'),
                'size' => 'regular',
            ],
            [
                'key' => 'eastern-desert',
                'photo' => 'photos/eastern-desert',
                'alt' => $this->lang->get('dest_desert_alt'),
                'title' => $this->lang->get('dest_desert_title'),
                'subtitle' => $this->lang->get('dest_desert_sub'),
                'href' => $this->url->localized('category/safari-desert', $locale),
                'size' => 'wide',
            ],
            [
                'key' => 'sahl-hasheesh',
                'photo' => 'photos/sahl-hasheesh',
                'alt' => $this->lang->get('dest_sahl_alt'),
                'title' => $this->lang->get('dest_sahl_title'),
                'subtitle' => $this->lang->get('dest_sahl_sub'),
                'href' => $this->url->localized('category/sea-islands', $locale),
                'size' => 'regular',
            ],
        ];

        $seo = [
            'title' => $this->lang->get('home_meta_title'),
            'description' => $this->lang->get('home_meta_description'),
            'canonical' => $this->url->localized('', $locale),
            'hreflang_en' => $this->url->localized('', 'en'),
            'hreflang_ar' => $this->url->localized('', 'ar'),
            'og_image' => $this->imageUrl->resolve('photos/day-boats', 960),
            'og_type' => 'website',
            'noindex' => $siteSettings['seo_noindex'],
            'json_ld' => array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'TravelAgency',
                'name' => $this->lang->get('site_name'),
                'url' => $this->url->localized('', $locale),
                'image' => $this->imageUrl->resolve('photos/day-boats', 960),
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressLocality' => 'Hurghada',
                    'addressCountry' => 'EG',
                ],
                // Added only once the company fills them in.
                'telephone' => $siteSettings['whatsapp_number'],
                'email' => $siteSettings['contact_email'],
                'sameAs' => array_values(array_filter([
                    $siteSettings['social_facebook'], $siteSettings['social_instagram'], $siteSettings['social_tiktok'],
                ])),
            ]),
        ];

        $html = $this->view->render('home', [
            'request' => $request,
            'seo' => $seo,
            'heroPhoto' => 'photos/day-boats',
            'categories' => $categories,
            'featuredTrips' => $featured,
            'tierShowcase' => $tierShowcase,
            'destinations' => $destinations,
            'testimonials' => $testimonials,
            'customerPhotos' => $customerPhotos,
            'todayIso' => date('Y-m-d'),
            'siteSettings' => $siteSettings,
            'isHome' => true,
        ]);

        return Response::html($html, 200);
    }
}
