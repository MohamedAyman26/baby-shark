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
use App\Repositories\SettingsRepository;
use App\Services\BookingInput;
use App\Services\PhoneNumber;
use App\Services\RateLimiter;

/** Shared behaviour for public pages that accept personal data. */
abstract class FormController
{
    /** Hidden field that people leave empty and simple bots fill in. */
    protected const HONEYPOT = 'company_website';

    /** @var list<array{iso: string, dial: string, name_en: string, name_ar: string}>|null */
    private static ?array $dialCodes = null;

    public function __construct(
        protected View $view,
        protected Lang $lang,
        protected Url $url,
        protected Session $session,
        protected Csrf $csrf,
        protected SettingsRepository $settings,
        protected RateLimiter $limiter
    ) {
    }

    /** @param array<string, mixed> $data */
    protected function page(string $template, string $title, array $data = [], int $status = 200): Response
    {
        $html = $this->view->render($template, $data + [
            'csrf' => $this->csrf,
            'honeypot' => self::HONEYPOT,
            'siteSettings' => $this->settings->publicContext($this->lang->locale()),
            'seo' => [
                'title' => $title . ' — ' . $this->lang->get('site_name'),
                'noindex' => true,
            ],
        ]);

        return Response::html($html, $status, ['Cache-Control' => 'no-store, private']);
    }

    protected function message(int $status, string $key): Response
    {
        return $this->page('errors/message', $this->lang->get($key . '_title'), [
            'code' => $status,
            'heading' => $this->lang->get($key . '_title'),
            'text' => $this->lang->get($key . '_text'),
        ], $status);
    }

    protected function notFound(): Response
    {
        return $this->message(404, 'not_found_trip');
    }

    protected function redirect(string $path): Response
    {
        return Response::redirect($this->url->localized($path, $this->lang->locale()), 303)
            ->withHeader('Cache-Control', 'no-store, private');
    }

    /** Returns a response when the POST must not be processed. */
    protected function rejectUntrustedPost(Request $request): ?Response
    {
        $token = $request->post('_csrf');
        if (!$this->csrf->verify(is_string($token) ? $token : null)) {
            return $this->message(419, 'session_expired');
        }

        return null;
    }

    protected function isBot(Request $request): bool
    {
        $value = $request->post(self::HONEYPOT, '');

        return !is_string($value) || trim($value) !== '';
    }

    /**
     * Name, WhatsApp and length checks shared by every form.
     *
     * @param array<string, mixed> $input
     * @return array{0: ?string, 1: list<array{field: string, code: string, params: array<string, mixed>}>}
     */
    protected function checkContact(array $input): array
    {
        $errors = [];
        if (mb_strlen($input['name']) < 2) {
            $errors[] = ['field' => 'name', 'code' => 'name_required', 'params' => []];
        }
        foreach (BookingInput::MAX_LENGTHS as $field => $max) {
            if (mb_strlen((string) ($input[$field] ?? '')) > $max) {
                $errors[] = ['field' => $field, 'code' => 'too_long', 'params' => ['max' => $max]];
            }
        }

        $phone = null;
        if ($input['whatsapp'] === '') {
            $errors[] = ['field' => 'whatsapp', 'code' => 'phone_required', 'params' => []];
        } else {
            $phone = PhoneNumber::normalize($this->dialCode($input['phone_iso']), $input['whatsapp'], $input['phone_iso']);
            if ($phone === null) {
                $errors[] = ['field' => 'whatsapp', 'code' => 'phone_invalid', 'params' => []];
            }
        }

        return [$phone, $errors];
    }

    /** @return list<array{iso: string, dial: string, name_en: string, name_ar: string}> */
    protected static function dialCodes(): array
    {
        return self::$dialCodes ??= require dirname(__DIR__) . '/Data/dial_codes.php';
    }

    private function dialCode(string $iso): string
    {
        foreach (self::dialCodes() as $country) {
            if ($country['iso'] === $iso) {
                return $country['dial'];
            }
        }

        return '';
    }
}
