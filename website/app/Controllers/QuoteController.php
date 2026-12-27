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
use App\Repositories\PageRepository;
use App\Repositories\QuoteRequestRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\TripRepository;
use App\Services\BookingInput;
use App\Services\BookingPresenter;
use App\Services\RateLimiter;
use App\Services\RequestForm;
use App\Services\WhatsAppMessage;

/** Every price request: trips without a price, hotels, transfers, city experiences and general enquiries. */
final class QuoteController extends FormController
{
    private const TOKENS = 'quote_tokens';
    private const RESULTS = 'quote_results';

    public function __construct(
        View $view,
        Lang $lang,
        Url $url,
        Session $session,
        Csrf $csrf,
        SettingsRepository $settings,
        RateLimiter $limiter,
        private TripRepository $trips,
        private QuoteRequestRepository $requests,
        private PageRepository $pages,
        private BookingPresenter $presenter
    ) {
        parent::__construct($view, $lang, $url, $session, $csrf, $settings, $limiter);
    }

    /** @param array<string, string> $params */
    public function form(Request $request, array $params): Response
    {
        $subject = $this->tripSubject($params);

        return $subject === null ? $this->notFound() : $this->show($subject, $request);
    }

    /** @param array<string, string> $params */
    public function submit(Request $request, array $params): Response
    {
        $subject = $this->tripSubject($params);

        return $subject === null ? $this->notFound() : $this->save($request, $subject);
    }

    /** Hotel, airport and private transfer requests. @param array<string, string> $params */
    public function serviceForm(Request $request, array $params): Response
    {
        $subject = $this->serviceSubject($params);

        return $subject === null ? $this->message(404, 'not_found_page') : $this->show($subject, $request);
    }

    /** @param array<string, string> $params */
    public function serviceSubmit(Request $request, array $params): Response
    {
        $subject = $this->serviceSubject($params);

        return $subject === null ? $this->message(404, 'not_found_page') : $this->save($request, $subject);
    }

    /** @param array<string, string> $params */
    public function experienceForm(Request $request, array $params): Response
    {
        $subject = $this->experienceSubject($params);

        return $subject === null ? $this->message(404, 'not_found_page') : $this->show($subject, $request);
    }

    /** @param array<string, string> $params */
    public function experienceSubmit(Request $request, array $params): Response
    {
        $subject = $this->experienceSubject($params);

        return $subject === null ? $this->message(404, 'not_found_page') : $this->save($request, $subject);
    }

    /** @param array<string, string> $params */
    public function sent(Request $request, array $params): Response
    {
        $result = $this->sessionList(self::RESULTS)[$params['reference']] ?? null;
        if (!is_array($result)) {
            return $this->redirect('quote');
        }

        $rows = [['label' => $this->lang->get('booking_label_reference'), 'value' => $params['reference']]];
        foreach ($result as $row) {
            if ($row['value'] !== '') {
                $rows[] = ['label' => $this->lang->get($row['key']), 'value' => $row['value']];
            }
        }
        $message = (new WhatsAppMessage($this->lang, $this->presenter))
            ->compose($this->lang->get('whatsapp_quote_intro'), $rows);

        return $this->page('booking/quote-sent', $this->lang->get('quote_sent_title'), [
            'details' => $rows,
            'whatsappHref' => $this->settings->whatsappHref($message),
            'hideFab' => true,
        ]);
    }

    /** @param array<string, mixed> $subject */
    private function show(array $subject, Request $request): Response
    {
        /** @var RequestForm $form */
        $form = $subject['form'];
        $input = $form->normalize([]);
        $hotel = $request->query('hotel', '');
        if ($form->kind === 'hotel' && is_string($hotel) && $hotel !== '') {
            foreach ($this->pages->hotels($this->lang->locale()) as $row) {
                $input['hotel'] = $row['slug'] === $hotel ? (string) $row['name'] : $input['hotel'];
            }
        }

        return $this->renderForm($subject, $input, []);
    }

    /** @param array<string, mixed> $subject */
    private function save(Request $request, array $subject): Response
    {
        $rejected = $this->rejectUntrustedPost($request);
        if ($rejected !== null) {
            return $rejected;
        }
        if ($this->isBot($request)) {
            return $this->redirect('trips');
        }

        /** @var RequestForm $form */
        $form = $subject['form'];
        $input = $form->normalize($request->postAll());
        [$phone, $errors] = $this->checkContact($input);
        $errors = array_merge($errors, $form->check($input));

        $token = BookingInput::text($request->postAll(), 'request_token');
        $tokens = $this->sessionList(self::TOKENS);
        if (!array_key_exists($token, $tokens)) {
            return $this->message(419, 'session_expired');
        }
        if ($tokens[$token] !== '') {
            return $this->redirect('request/' . $tokens[$token]);
        }
        if ($errors !== []) {
            return $this->renderForm($subject, $input, $this->presenter->errors($errors), 422, $token);
        }
        if (!$this->limiter->allow('quote_ip', $request->ip(), 6, 3600)) {
            return $this->message(429, 'too_many_requests');
        }

        $reference = $this->requests->create([
            'request_type' => $form->type(),
            'locale' => $this->lang->locale(),
            'trip_id' => $subject['trip_id'],
            'customer_name' => $input['name'],
            'whatsapp_raw' => $input['whatsapp'],
            'whatsapp_normalized' => $phone,
        ] + $form->columns($input, $subject['stored_name']), $token);

        $tokens[$token] = $reference;
        $this->session->set(self::TOKENS, $tokens);
        $results = $this->sessionList(self::RESULTS);
        $results[$reference] = $this->summary($subject, $input);
        $this->session->set(self::RESULTS, array_slice($results, -10, null, true));

        return $this->redirect('request/' . $reference);
    }

    /**
     * What the visitor sees on the next page and sends on WhatsApp.
     *
     * @param array<string, mixed> $subject
     * @param array<string, string> $input
     * @return list<array{key: string, value: string}>
     */
    private function summary(array $subject, array $input): array
    {
        $rows = [['key' => 'request_subject', 'value' => (string) $subject['name']]];
        foreach ($subject['form']->fields() as $field) {
            $value = $input[$field['name']];
            if ($value !== '' && $field['choices'] !== []) {
                $value = $this->lang->get('request_' . $field['name'] . '_' . $value);
            } elseif ($field['input'] === 'date') {
                $value = $this->presenter->date($value);
            }
            $rows[] = ['key' => $field['name'] === 'notes' ? 'booking_label_notes' : $field['label'], 'value' => $value];
        }
        $rows[] = ['key' => 'booking_label_name', 'value' => $input['name']];

        return $rows;
    }

    /**
     * @param array<string, mixed> $subject
     * @param array<string, string> $input
     * @param array<string, string> $errors
     */
    private function renderForm(
        array $subject,
        array $input,
        array $errors,
        int $status = 200,
        ?string $token = null
    ): Response {
        if ($token === null) {
            $token = bin2hex(random_bytes(24));
            $tokens = $this->sessionList(self::TOKENS);
            $tokens[$token] = '';
            $this->session->set(self::TOKENS, array_slice($tokens, -10, null, true));
        }

        return $this->page('booking/quote', $subject['title'], [
            'subject' => $subject,
            'fields' => $subject['form']->fields(),
            'input' => $input,
            'errors' => $errors,
            'requestToken' => $token,
            'dialCodes' => self::dialCodes(),
            'minDate' => RequestForm::today(),
        ], $status);
    }

    /**
     * A general enquiry, or one about the trip in the address.
     *
     * @param array<string, string> $params
     * @return array<string, mixed>|null
     */
    private function tripSubject(array $params): ?array
    {
        $title = $this->lang->get('quote_title');
        if (!isset($params['slug'])) {
            return self::subject(new RequestForm('general'), 'quote', $title, $this->lang->get('quote_lead'));
        }
        $trip = $this->trips->findBySlug($params['slug'], $this->lang->locale());

        return $trip === null ? null : [
            'name' => $trip['name'],
            'trip_id' => $trip['id'],
        ] + self::subject(new RequestForm('trip'), 'quote/' . $trip['slug'], $title, $this->lang->get('quote_lead'));
    }

    /**
     * @param array<string, string> $params
     * @return array<string, mixed>|null
     */
    private function serviceSubject(array $params): ?array
    {
        $kind = $params['service'] ?? '';
        if (!in_array($kind, RequestForm::SERVICES, true)) {
            return null;
        }
        $title = $this->lang->get('service_' . $kind . '_title');

        return ['name' => $title, 'back' => ['transfers-hotels', $this->lang->get('nav_transfers_hotels')]]
            + self::subject(new RequestForm($kind), 'transfers-hotels/' . $kind, $title, $this->lang->get('service_' . $kind . '_lead'));
    }

    /**
     * @param array<string, string> $params
     * @return array<string, mixed>|null
     */
    private function experienceSubject(array $params): ?array
    {
        $slug = 'hurghada/' . ($params['slug'] ?? '');
        $page = $this->pages->find($slug, $this->lang->locale());

        return $page === null ? null : [
            'name' => $page['title'],
            'stored_name' => $this->pages->find($slug, 'ar')['title'] ?? $page['title'],
            'back' => [$slug, $page['title']],
        ] + self::subject(new RequestForm('experience'), $slug . '/quote', $this->lang->get('quote_title'), $this->lang->get('quote_lead'));
    }

    /** @return array<string, mixed> */
    private static function subject(RequestForm $form, string $path, string $title, string $lead): array
    {
        return [
            'form' => $form, 'path' => $path, 'title' => $title, 'lead' => $lead,
            'name' => '', 'stored_name' => '', 'trip_id' => null, 'back' => null,
        ];
    }

    /** @return array<string, mixed> */
    private function sessionList(string $key): array
    {
        $list = $this->session->get($key, []);

        return is_array($list) ? $list : [];
    }
}
