<?php

declare(strict_types=1);

use App\Admin\AccountController;
use App\Admin\BookingsController;
use App\Admin\CustomersController;
use App\Admin\DashboardController;
use App\Admin\Panel;
use App\Admin\RecordController;
use App\Admin\RequestsController;
use App\Admin\ReviewController;
use App\Admin\RoomsController;
use App\Admin\SettingsController;
use App\Admin\TripsController;
use App\Admin\UsersController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

/**
 * Admin panel routes: method, path, who may open it, controller, action.
 * "guest" is open to anyone, "staff" needs any account, "admin" needs an administrator.
 */
return static function (Router $router, Panel $panel): void {
    $routes = [
        ['get', 'setup', 'guest', AccountController::class, 'setupForm'],
        ['post', 'setup', 'guest', AccountController::class, 'setup'],
        ['get', 'login', 'guest', AccountController::class, 'loginForm'],
        ['post', 'login', 'guest', AccountController::class, 'login'],
        ['post', 'logout', 'staff', AccountController::class, 'logout'],
        ['get', 'password', 'staff', AccountController::class, 'passwordForm'],
        ['post', 'password', 'staff', AccountController::class, 'password'],

        ['get', '', 'staff', DashboardController::class, 'index'],

        ['get', 'bookings', 'staff', BookingsController::class, 'index'],
        ['get', 'bookings/export', 'admin', BookingsController::class, 'export'],
        ['get', 'bookings/{id}', 'staff', BookingsController::class, 'show'],
        ['post', 'bookings/{id}/status', 'staff', BookingsController::class, 'status'],
        ['post', 'bookings/{id}/notes', 'staff', BookingsController::class, 'notes'],
        ['post', 'bookings/{id}/price', 'staff', BookingsController::class, 'price'],

        ['get', 'customers', 'staff', CustomersController::class, 'index'],
        ['get', 'customers/export', 'admin', CustomersController::class, 'export'],
        ['get', 'customers/{id}', 'staff', CustomersController::class, 'show'],
        ['post', 'customers/{id}', 'staff', CustomersController::class, 'save'],

        ['get', 'requests', 'staff', RequestsController::class, 'index'],
        ['get', 'requests/{id}', 'staff', RequestsController::class, 'show'],
        ['post', 'requests/{id}', 'staff', RequestsController::class, 'save'],

        ['get', 'trips', 'admin', TripsController::class, 'index'],
        ['get', 'trips/new', 'admin', TripsController::class, 'form'],
        ['post', 'trips/new', 'admin', TripsController::class, 'save'],
        ['get', 'trips/{id}', 'admin', TripsController::class, 'form'],
        ['post', 'trips/{id}', 'admin', TripsController::class, 'save'],
        ['post', 'trips/{id}/archive', 'admin', TripsController::class, 'archive'],
        ['get', 'trips/{id}/prices', 'admin', TripsController::class, 'prices'],
        ['post', 'trips/{id}/prices', 'admin', TripsController::class, 'savePricing'],
        ['get', 'trips/{id}/schedule', 'admin', TripsController::class, 'schedule'],
        ['post', 'trips/{id}/schedule', 'admin', TripsController::class, 'saveSchedule'],
        ['get', 'trips/{id}/images', 'admin', TripsController::class, 'images'],
        ['post', 'trips/{id}/images', 'admin', TripsController::class, 'saveImages'],
        ['post', 'trips/{id}/images/upload', 'admin', TripsController::class, 'uploadImages'],

        ['get', 'review', 'admin', ReviewController::class, 'index'],
        ['post', 'review/trips/{id}', 'admin', ReviewController::class, 'approvePrice'],
        ['post', 'review/notes/{id}', 'admin', ReviewController::class, 'resolveNote'],
        ['get', 'price-history', 'admin', ReviewController::class, 'priceHistory'],

        ['get', 'data/{resource}', 'admin', RecordController::class, 'index'],
        ['get', 'data/{resource}/{id}', 'admin', RecordController::class, 'form'],
        ['post', 'data/{resource}/{id}', 'admin', RecordController::class, 'save'],
        ['post', 'data/{resource}/{id}/delete', 'admin', RecordController::class, 'delete'],

        ['get', 'rooms/{id}/availability', 'admin', RoomsController::class, 'availability'],
        ['post', 'rooms/{id}/availability', 'admin', RoomsController::class, 'saveAvailability'],

        ['get', 'settings', 'admin', SettingsController::class, 'form'],
        ['post', 'settings', 'admin', SettingsController::class, 'save'],

        ['get', 'users', 'admin', UsersController::class, 'index'],
        ['get', 'users/{id}', 'admin', UsersController::class, 'form'],
        ['post', 'users/{id}', 'admin', UsersController::class, 'save'],
    ];

    foreach ($routes as [$method, $path, $access, $controller, $action]) {
        $router->{$method}(
            '/admin/' . $path,
            static fn (Request $request, array $params = []): Response => $panel->handle(
                $access,
                $request,
                static fn (): Response => (new $controller($panel))->{$action}($request, $params)
            )
        );
    }
};
