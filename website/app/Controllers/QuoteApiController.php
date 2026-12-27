<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\TripRepository;
use App\Services\BookingInput;
use App\Services\BookingPresenter;
use App\Services\PriceCalculator;
use App\Services\RateLimiter;

/** Live price preview used by the trip page and the booking form. */
final class QuoteApiController
{
    public function __construct(
        private Lang $lang,
        private TripRepository $trips,
        private PriceCalculator $calculator,
        private BookingPresenter $presenter,
        private RateLimiter $limiter
    ) {
    }

    /** @param array<string, string> $params */
    public function show(Request $request, array $params): Response
    {
        if (!$this->limiter->allow('quote_api_ip', $request->ip(), 120, 60)) {
            return $this->failure(429, 'booking_error_price_busy');
        }

        $trip = $this->trips->findBySlug($params['slug'], $this->lang->locale());
        if ($trip === null) {
            return $this->failure(404, 'booking_error_trip_unavailable');
        }

        $input = array_intersect_key($request->queryAll(), array_flip(BookingInput::PRICING_FIELDS));
        $price = $this->calculator->calculate((int) $trip['id'], $input);

        return Response::json([
            'status' => $price['status'],
            'errors' => (object) $this->presenter->errors($price['errors']),
            'notes' => $this->presenter->manualNotes($price),
            'lines' => $this->presenter->priceLines($price),
            'totals' => $this->presenter->totals($price),
        ], 200, ['Cache-Control' => 'no-store']);
    }

    private function failure(int $status, string $key): Response
    {
        return Response::json([
            'status' => 'rejected',
            'errors' => ['trip' => $this->lang->get($key)],
            'notes' => [],
            'lines' => [],
            'totals' => [],
        ], $status, ['Cache-Control' => 'no-store']);
    }
}
