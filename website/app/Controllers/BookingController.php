<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Url;
use App\Core\View;
use App\Repositories\BookingRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\TripRepository;
use App\Services\BookingInput;
use App\Services\BookingPresenter;
use App\Services\BookingService;
use App\Services\BookingSnapshot;
use App\Services\PhoneNumber;
use App\Services\PriceCalculator;
use App\Services\RateLimiter;
use App\Services\TripFormOptions;
use App\Services\WhatsAppMessage;

final class BookingController extends FormController
{
    private const DRAFT = 'booking_draft';
    private const GRANTS = 'booking_grants';
    private const CONTACT_FIELDS = ['name', 'phone_iso', 'whatsapp', 'hotel_name', 'hotel_location', 'notes'];

    public function __construct(
        View $view,
        Lang $lang,
        Url $url,
        Session $session,
        Csrf $csrf,
        SettingsRepository $settings,
        RateLimiter $limiter,
        private TripRepository $trips,
        private PriceCalculator $calculator,
        private TripFormOptions $formOptions,
        private BookingSnapshot $snapshots,
        private BookingPresenter $presenter,
        private BookingService $bookings,
        private BookingRepository $bookingRecords
    ) {
        parent::__construct($view, $lang, $url, $session, $csrf, $settings, $limiter);
    }

    /** @param array<string, string> $params */
    public function form(Request $request, array $params): Response
    {
        $trip = $this->trips->findBySlug($params['slug'], $this->lang->locale());
        if ($trip === null) {
            return $this->notFound();
        }
        if ($trip['price_status'] === 'needs_review') {
            return $this->redirect('quote/' . $trip['slug']);
        }

        $choices = array_intersect_key($request->queryAll(), array_flip(BookingInput::PRICING_FIELDS));
        $draft = $this->draft();
        $saved = [];
        if ($draft !== null && $draft['reference'] === null) {
            // Contact details follow the visitor; trip choices only make sense for the same trip.
            $saved = $draft['slug'] === $trip['slug'] && $choices === []
                ? $draft['input']
                : array_intersect_key($draft['input'], array_flip(self::CONTACT_FIELDS));
        }

        $errors = [];
        if ($this->session->getFlash('booking_recheck') === true && $draft !== null) {
            $price = $this->calculator->calculate((int) $trip['id'], $draft['input'], null, true);
            $errors = $this->presenter->errors($price['errors']);
        }

        return $this->renderForm($trip, $choices + $saved, $errors);
    }

    /** @param array<string, string> $params */
    public function submit(Request $request, array $params): Response
    {
        $rejected = $this->rejectUntrustedPost($request);
        if ($rejected !== null) {
            return $rejected;
        }

        $trip = $this->trips->findBySlug($params['slug'], $this->lang->locale());
        if ($trip === null) {
            return $this->notFound();
        }
        if ($trip['price_status'] === 'needs_review') {
            return $this->redirect('quote/' . $trip['slug']);
        }
        if ($this->isBot($request)) {
            return $this->redirect('trips/' . $trip['slug']);
        }

        $input = BookingInput::normalize($request->postAll());
        $price = $this->calculator->calculate((int) $trip['id'], $input, null, true);
        [$phone, $contactErrors] = $this->checkContact($input);
        $errors = array_merge($price['errors'], $contactErrors);

        $draft = [
            'slug' => $trip['slug'],
            'input' => $input,
            'phone' => $phone,
            'key' => null,
            'fingerprint' => null,
            'reference' => null,
        ];
        if ($errors !== []) {
            $this->session->set(self::DRAFT, $draft);

            return $this->renderForm($trip, $input, $this->presenter->errors($errors), 422);
        }

        $draft['key'] = bin2hex(random_bytes(32));
        $draft['fingerprint'] = BookingSnapshot::priceFingerprint($price);
        $this->session->set(self::DRAFT, $draft);

        return $this->redirect('book/' . $trip['slug'] . '/review');
    }

    /** @param array<string, string> $params */
    public function review(Request $request, array $params): Response
    {
        $trip = $this->trips->findBySlug($params['slug'], $this->lang->locale());
        if ($trip === null) {
            return $this->notFound();
        }

        $draft = $this->reviewableDraft($params['slug']);
        if ($draft === null) {
            return $this->redirect('book/' . $params['slug']);
        }
        if ($draft['reference'] !== null) {
            return $this->redirect('booking/' . $draft['reference']);
        }

        return $this->renderReview($trip, $draft);
    }

    /** @param array<string, string> $params */
    public function confirm(Request $request, array $params): Response
    {
        $rejected = $this->rejectUntrustedPost($request);
        if ($rejected !== null) {
            return $rejected;
        }

        $trip = $this->trips->findBySlug($params['slug'], $this->lang->locale());
        if ($trip === null) {
            return $this->notFound();
        }

        $draft = $this->reviewableDraft($params['slug']);
        if ($draft === null) {
            return $this->redirect('book/' . $params['slug']);
        }
        if ($draft['reference'] !== null) {
            return $this->redirect('booking/' . $draft['reference']);
        }

        // The page being confirmed must be the one describing the current draft and its current price.
        $seen = $request->post('review');
        if (!is_string($seen) || !hash_equals(self::reviewToken($draft), $seen)) {
            $this->session->flash('booking_changed', true);

            return $this->redirect('book/' . $trip['slug'] . '/review');
        }

        $price = $this->calculator->calculate((int) $trip['id'], $draft['input'], null, true);
        if (BookingSnapshot::priceFingerprint($price) !== $draft['fingerprint']) {
            return $this->renderReview($trip, $draft);
        }

        $isNonRefundable = $trip['cancellation'] === 'non_refundable';
        $acceptsTerms = $request->post('consent_terms') === '1';
        $acceptsNonRefundable = $request->post('consent_non_refundable') === '1';
        if (!$acceptsTerms || ($isNonRefundable && !$acceptsNonRefundable)) {
            return $this->renderReview($trip, $draft, [
                'consent_terms' => $acceptsTerms,
                'consent_non_refundable' => $acceptsNonRefundable,
            ]);
        }

        if (
            !$this->limiter->allow('booking_ip', $request->ip(), 6, 3600)
            || !$this->limiter->allow('booking_phone', (string) $draft['phone'], 5, 3600)
        ) {
            return $this->message(429, 'too_many_requests');
        }

        $reference = $this->bookings->place(
            (int) $trip['id'],
            $draft['input'],
            $price,
            $this->snapshots->build($trip, $draft['input'], $price, $this->cancellationText($trip)),
            (string) $draft['phone'],
            $this->lang->locale(),
            (string) $draft['key'],
            $isNonRefundable && $acceptsNonRefundable
        );

        $draft['reference'] = $reference;
        $this->session->set(self::DRAFT, $draft);
        $this->grant($reference);

        return $this->redirect('booking/' . $reference);
    }

    /** @param array<string, string> $params */
    public function show(Request $request, array $params): Response
    {
        $reference = strtoupper($params['reference']);
        $booking = in_array($reference, $this->grants(), true)
            ? $this->bookingRecords->findPublic($reference)
            : null;
        if ($booking === null) {
            return $this->redirect('track');
        }

        $message = (new WhatsAppMessage($this->lang, $this->presenter))->booking($reference, $booking['snapshot']);

        return $this->page('booking/show', $this->lang->get('booking_show_title', ['reference' => $reference]), [
            'booking' => $booking,
            'details' => $this->presenter->details($booking['snapshot']),
            'priceLines' => $this->presenter->priceLines($booking['snapshot']['price']),
            'totals' => $this->presenter->totals($booking['snapshot']['price']),
            'whatsappHref' => $this->settings->whatsappHref($message),
            'hideFab' => true,
        ]);
    }

    public function trackForm(Request $request): Response
    {
        return $this->renderTrack();
    }

    public function track(Request $request): Response
    {
        $rejected = $this->rejectUntrustedPost($request);
        if ($rejected !== null) {
            return $rejected;
        }

        $reference = strtoupper(BookingInput::text(['v' => $request->post('reference')], 'v'));
        $typedPhone = BookingInput::text(['v' => $request->post('whatsapp')], 'v');
        if (!$this->limiter->allow('track_ip', $request->ip(), 8, 900)) {
            return $this->renderTrack($reference, 'booking_error_track_limit', 429);
        }

        // An unknown reference is compared with a dummy number so both failures behave the same.
        $stored = $this->bookingRecords->whatsappFor(mb_substr($reference, 0, 32));
        $matches = PhoneNumber::matches($stored ?? '000000000000', $typedPhone);
        if ($stored === null || !$matches) {
            return $this->renderTrack($reference, 'booking_error_track', 422);
        }

        $this->grant($reference);

        return $this->redirect('booking/' . $reference);
    }

    public function mine(Request $request): Response
    {
        $bookings = [];
        foreach ($this->bookingRecords->findManyPublic($this->grants()) as $booking) {
            $bookings[] = [
                'reference' => $booking['reference'],
                'status' => $booking['status'],
                'trip' => $this->presenter->localized($booking['snapshot']['trip']),
                'date' => $this->presenter->date((string) $booking['snapshot']['date']),
                'href' => $this->url->localized('booking/' . $booking['reference'], $this->lang->locale()),
            ];
        }

        return $this->page('booking/mine', $this->lang->get('nav_my_bookings'), ['bookings' => $bookings]);
    }

    /**
     * @param array<string, mixed> $trip
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    private function renderForm(array $trip, array $values, array $errors, int $status = 200): Response
    {
        $input = BookingInput::normalize($values);
        $options = $this->formOptions->forTrip($trip, $this->lang->locale());
        $input = TripFormOptions::withDefaults($input, $options, $values);
        $price = $this->calculator->calculate((int) $trip['id'], $input);

        return $this->page('booking/form', $this->lang->get('booking_heading', ['trip' => $trip['name']]), [
            'trip' => $trip,
            'input' => $input,
            'options' => $options,
            'errors' => $errors,
            'price' => $price,
            'priceLines' => $this->presenter->priceLines($price),
            'totals' => $this->presenter->totals($price),
            'priceNotes' => $this->presenter->manualNotes($price),
            'priceErrors' => array_values($this->presenter->errors($price['errors'])),
            'dialCodes' => self::dialCodes(),
        ], $status);
    }

    /**
     * @param array<string, mixed> $trip
     * @param array<string, mixed> $draft
     * @param array<string, bool>|null $consents values to restore when a consent is missing
     */
    private function renderReview(array $trip, array $draft, ?array $consents = null): Response
    {
        $price = $this->calculator->calculate((int) $trip['id'], $draft['input'], null, true);
        if (!in_array($price['status'], ['ok', 'manual'], true)) {
            $this->session->flash('booking_recheck', true);

            return $this->redirect('book/' . $trip['slug']);
        }

        $fingerprint = BookingSnapshot::priceFingerprint($price);
        $priceChanged = $fingerprint !== $draft['fingerprint'];
        $draft['fingerprint'] = $fingerprint;
        $this->session->set(self::DRAFT, $draft);
        $snapshot = $this->snapshots->build($trip, $draft['input'], $price, $this->cancellationText($trip));

        return $this->page('booking/review', $this->lang->get('booking_review_title'), [
            'trip' => $trip,
            'details' => $this->presenter->details($snapshot),
            'whatsapp' => '+' . $draft['phone'],
            'price' => $price,
            'priceLines' => $this->presenter->priceLines($price),
            'totals' => $this->presenter->totals($price),
            'priceNotes' => $this->presenter->manualNotes($price),
            'priceChanged' => $priceChanged,
            'draftChanged' => $this->session->getFlash('booking_changed') === true,
            'cancellation' => $snapshot['cancellation'],
            'consents' => $consents,
            'reviewToken' => self::reviewToken($draft),
        ], $consents === null ? 200 : 422);
    }

    private function renderTrack(string $reference = '', string $errorKey = '', int $status = 200): Response
    {
        return $this->page('booking/track', $this->lang->get('track_title'), [
            'reference' => $reference,
            'error' => $errorKey === '' ? '' : $this->lang->get($errorKey),
        ], $status);
    }

    /** @param array<string, mixed> $trip */
    private function cancellationText(array $trip): string
    {
        if ($trip['cancellation'] === 'non_refundable') {
            return $this->lang->get('trip_non_refundable_notice_booking');
        }

        $text = (string) $this->settings->publicContext($this->lang->locale())['cancellation_cutoff_text'];

        return $text !== '' ? $text : $this->lang->get('trip_standard_cancellation_fallback');
    }

    /** @return array<string, mixed>|null */
    private function draft(): ?array
    {
        $draft = $this->session->get(self::DRAFT);

        return is_array($draft) ? $draft : null;
    }

    /** @return array<string, mixed>|null */
    private function reviewableDraft(string $slug): ?array
    {
        $draft = $this->draft();

        return $draft !== null && $draft['slug'] === $slug && is_string($draft['key']) ? $draft : null;
    }

    /** @param array<string, mixed> $draft */
    private static function reviewToken(array $draft): string
    {
        return hash('sha256', $draft['key'] . '|' . $draft['fingerprint']);
    }

    /** @return list<string> */
    private function grants(): array
    {
        $grants = $this->session->get(self::GRANTS, []);

        return is_array($grants) ? array_values(array_filter($grants, 'is_string')) : [];
    }

    private function grant(string $reference): void
    {
        $grants = array_values(array_unique([...$this->grants(), $reference]));
        $this->session->set(self::GRANTS, array_slice($grants, -30));
    }
}
