<?php

declare(strict_types=1);

namespace App\Admin;

use App\Core\Csrf;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Url;
use App\Core\View;
use App\Repositories\SettingsRepository;
use App\Services\PriceService;
use App\Services\RateLimiter;

/** Everything admin controllers share, and the single gate every admin request passes through. */
final class Panel
{
    public readonly Db $db;
    public readonly Auth $auth;

    public function __construct(
        \PDO $pdo,
        public readonly View $view,
        public readonly Lang $lang,
        public readonly Url $url,
        public readonly Session $session,
        public readonly Csrf $csrf,
        public readonly SettingsRepository $settings,
        public readonly RateLimiter $limiter,
        public readonly PriceService $prices,
        public readonly string $rootDir,
        public readonly string $setupKey
    ) {
        $this->db = new Db($pdo);
        $this->auth = new Auth($this->db, $session, $csrf);
    }

    /**
     * @param string $access "guest", "staff" (any signed-in user) or "admin"
     * @param callable(): Response $action
     */
    public function handle(string $access, Request $request, callable $action): Response
    {
        $this->lang->setLocale('ar');
        $response = $this->refusal($access, $request) ?? $action();

        return $response
            ->withHeader('Cache-Control', 'no-store, private')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    /** @param array<string, mixed> $data */
    public function page(string $template, string $title, array $data = [], int $status = 200): Response
    {
        $shared = [
            'title' => $title,
            'admin' => $this,
            'csrf' => $this->csrf,
            'currentUser' => $this->auth->user(),
            'flash' => $this->session->getFlash('admin_notice'),
        ];
        $content = $this->view->render('admin/' . $template, $data + $shared);

        return Response::html($this->view->render('admin/layout', ['content' => $content] + $shared), $status);
    }

    public function message(int $status, string $title, string $text): Response
    {
        return $this->page('message', $title, ['text' => $text], $status);
    }

    public function notFound(): Response
    {
        return $this->message(404, 'الصفحة غير موجودة', 'ربما حُذف هذا السجل أو تغيّر رابطه.');
    }

    public function link(string $path = ''): string
    {
        return $this->url->to(rtrim('admin/' . ltrim($path, '/'), '/'));
    }

    /** Redirects after a completed action, with an optional confirmation message. */
    public function redirect(string $path, string $notice = '', string $tone = 'success'): Response
    {
        if ($notice !== '') {
            $this->session->flash('admin_notice', ['message' => $notice, 'tone' => $tone]);
        }

        return Response::redirect($this->link($path), 303);
    }

    /** @param array<string, mixed> $details never pass passwords or customer data */
    public function audit(string $action, string $entity = '', ?int $entityId = null, array $details = []): void
    {
        $this->db->insert('audit_log', [
            'user_id' => $this->auth->user()['id'] ?? null,
            'action' => $action,
            'entity_type' => $entity !== '' ? $entity : null,
            'entity_id' => $entityId,
            'details_json' => $details !== [] ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
        ]);
    }

    private function refusal(string $access, Request $request): ?Response
    {
        if ($access !== 'guest') {
            if ($this->auth->user() === null) {
                return Response::redirect($this->link($this->auth->needsSetup() ? 'setup' : 'login'), 303);
            }
            if ($access === 'admin' && !$this->auth->isAdmin()) {
                return $this->message(403, 'هذه الصفحة للمدير فقط', 'حسابك لا يملك صلاحية فتح هذه الصفحة.');
            }
        }
        if ($request->method() === 'POST') {
            $token = $request->post('_csrf');
            if (!$this->csrf->verify(is_string($token) ? $token : null)) {
                return $this->message(
                    419,
                    'انتهت الجلسة أو حجم الملف أكبر من المسموح',
                    'لم يُحفظ شيء. ارجع إلى الصفحة السابقة وحدّثها ثم أعد المحاولة.'
                );
            }
        }

        return null;
    }
}
