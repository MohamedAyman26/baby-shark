<?php

declare(strict_types=1);

use App\Admin\Panel;
use App\Controllers\BookingController;
use App\Controllers\HomeController;
use App\Controllers\PageController;
use App\Controllers\QuoteApiController;
use App\Controllers\QuoteController;
use App\Controllers\SitemapController;
use App\Controllers\TripController;
use App\Core\Csrf;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\Url;
use App\Core\View;
use App\Repositories\BookingRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\PageRepository;
use App\Repositories\PricingRepository;
use App\Repositories\QuoteRequestRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\TripRepository;
use App\Services\BookingPresenter;
use App\Services\BookingService;
use App\Services\BookingSnapshot;
use App\Services\ImageUrl;
use App\Services\PriceCalculator;
use App\Services\PriceService;
use App\Services\RateLimiter;
use App\Services\TripFormOptions;

/**
 * Registers all routes on the given Router.
 * Returns void; shared between public/index.php and in-process tests.
 */
return static function (
    Router $router,
    PDO $pdo,
    Lang $lang,
    Url $url,
    View $view,
    string $rootDir,
    Session $session,
    Csrf $csrf,
    string $defaultLocale = 'en',
    string $setupKey = ''
): void {
    $settingsRepo = new SettingsRepository($pdo);
    $categoryRepo = new CategoryRepository($pdo);
    $priceService = new PriceService($settingsRepo->globalPriceMultiplier());
    $tripRepo = new TripRepository($pdo, $priceService);
    $imageUrl = new ImageUrl($url);

    $view->share('view', $view);
    $view->share('lang', $lang);
    $view->share('url', $url);
    $view->share('imageUrl', $imageUrl);
    $view->share('priceService', $priceService);

    $shareLayoutContext = static function (string $locale) use ($view, $lang, $settingsRepo, $categoryRepo): void {
        $lang->setLocale($locale);
        $view->share('siteSettings', $settingsRepo->publicContext($locale));
        $view->share('navCategories', $categoryRepo->allActive($locale));
    };

    $homeController = new HomeController($view, $lang, $url, $tripRepo, $categoryRepo, $settingsRepo, $imageUrl);
    $pricingRepo = new PricingRepository($pdo);
    $formOptions = new TripFormOptions($pricingRepo);
    $calculator = new PriceCalculator($pricingRepo, $priceService, $settingsRepo);
    $presenter = new BookingPresenter($lang);
    $rateLimiter = new RateLimiter($pdo);
    $pageRepo = new PageRepository($pdo);
    $pageController = new PageController($view, $lang, $url, $settingsRepo, $rootDir, $pageRepo, $imageUrl);
    $tripController = new TripController($view, $lang, $url, $tripRepo, $categoryRepo, $settingsRepo, $imageUrl, $formOptions, $pageController);
    $quoteApiController = new QuoteApiController($lang, $tripRepo, $calculator, $presenter, $rateLimiter);
    $bookingController = new BookingController(
        $view,
        $lang,
        $url,
        $session,
        $csrf,
        $settingsRepo,
        $rateLimiter,
        $tripRepo,
        $calculator,
        $formOptions,
        new BookingSnapshot($pricingRepo),
        $presenter,
        new BookingService($pdo),
        new BookingRepository($pdo)
    );
    $quoteController = new QuoteController(
        $view,
        $lang,
        $url,
        $session,
        $csrf,
        $settingsRepo,
        $rateLimiter,
        $tripRepo,
        new QuoteRequestRepository($pdo),
        $pageRepo,
        $presenter
    );

    // Root redirects to default locale.
    $router->get('/', static function () use ($url, $defaultLocale): Response {
        $target = Lang::isSupported($defaultLocale) ? $defaultLocale : 'en';
        return Response::redirect($url->localized('', $target), 302);
    });

    $sitemapController = new SitemapController($pdo, $url, $pageRepo, $settingsRepo);
    $router->get('/robots.txt', $sitemapController->robots(...));
    $router->get('/sitemap.xml', $sitemapController->sitemap(...));

    foreach (Lang::supported() as $supportedLocale) {
        $router->get('/' . $supportedLocale, static function (Request $req) use ($homeController, $shareLayoutContext, $supportedLocale): Response {
            $shareLayoutContext($supportedLocale);
            return $homeController->index($req);
        });

        $router->get('/' . $supportedLocale . '/trips', static function (Request $req) use ($tripController, $shareLayoutContext, $supportedLocale): Response {
            $shareLayoutContext($supportedLocale);
            return $tripController->index($req);
        });

        $router->get('/' . $supportedLocale . '/category/{slug}', static function (Request $req, array $params) use ($tripController, $shareLayoutContext, $supportedLocale): Response {
            $shareLayoutContext($supportedLocale);
            return $tripController->category($req, $params);
        });

        $router->get('/' . $supportedLocale . '/trips/{slug}', static function (Request $req, array $params) use ($tripController, $shareLayoutContext, $supportedLocale): Response {
            $shareLayoutContext($supportedLocale);
            return $tripController->show($req, $params);
        });

        /** @var list<array{0: string, 1: string, 2: callable(Request, array<string, string>): Response}> $routes */
        $routes = [
            ['get', 'api/trips/{slug}/quote', $quoteApiController->show(...)],
            ['get', 'book/{slug}', $bookingController->form(...)],
            ['post', 'book/{slug}', $bookingController->submit(...)],
            ['get', 'book/{slug}/review', $bookingController->review(...)],
            ['post', 'book/{slug}/confirm', $bookingController->confirm(...)],
            ['get', 'booking/{reference}', $bookingController->show(...)],
            ['get', 'track', $bookingController->trackForm(...)],
            ['post', 'track', $bookingController->track(...)],
            ['get', 'my-bookings', $bookingController->mine(...)],
            ['get', 'quote', $quoteController->form(...)],
            ['post', 'quote', $quoteController->submit(...)],
            ['get', 'quote/{slug}', $quoteController->form(...)],
            ['post', 'quote/{slug}', $quoteController->submit(...)],
            ['get', 'request/{reference}', $quoteController->sent(...)],
            ['get', 'transfers-hotels', $pageController->transfersHotels(...)],
            ['get', 'transfers-hotels/{service}', $quoteController->serviceForm(...)],
            ['post', 'transfers-hotels/{service}', $quoteController->serviceSubmit(...)],
            ['get', 'hurghada', $pageController->hurghada(...)],
            ['get', 'hurghada/{slug}', $pageController->experience(...)],
            ['get', 'hurghada/{slug}/quote', $quoteController->experienceForm(...)],
            ['post', 'hurghada/{slug}/quote', $quoteController->experienceSubmit(...)],
            ['get', 'contact', $pageController->contact(...)],
            ['get', 'faq', $pageController->faq(...)],
            ['get', 'photo-credits', $pageController->photoCredits(...)],
        ];
        foreach (PageController::TEXT_PAGES as $slug) {
            $routes[] = ['get', $slug, static fn (Request $req): Response => $pageController->text($req, $slug)];
        }
        foreach ($routes as [$method, $path, $action]) {
            $router->{$method}(
                '/' . $supportedLocale . '/' . $path,
                static function (Request $req, array $params) use ($action, $shareLayoutContext, $supportedLocale): Response {
                    $shareLayoutContext($supportedLocale);
                    return $action($req, $params);
                }
            );
        }
    }

    $registerAdmin = require __DIR__ . '/admin_routes.php';
    $registerAdmin($router, new Panel(
        $pdo,
        $view,
        $lang,
        $url,
        $session,
        $csrf,
        $settingsRepo,
        $rateLimiter,
        $priceService,
        $rootDir,
        $setupKey
    ));

    $router->setNotFound(static function (Request $req) use ($pageController, $shareLayoutContext, $defaultLocale): Response {
        $locale = Lang::isSupported($defaultLocale) ? $defaultLocale : 'en';
        if (preg_match('#^/(en|ar)(?:/|$)#', $req->path(), $matches) === 1) {
            $locale = $matches[1];
        }
        $shareLayoutContext($locale);
        return $pageController->notFound($req);
    });
};
