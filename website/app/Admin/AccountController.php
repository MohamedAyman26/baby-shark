<?php

declare(strict_types=1);

namespace App\Admin;

use App\Core\Request;
use App\Core\Response;

/** First-time setup, sign in, sign out and password change. */
final class AccountController extends Controller
{
    private const MIN_SETUP_KEY = 16;

    /** @return array<string, array<string, mixed>> */
    private static function setupFields(): array
    {
        return [
            'setup_key' => ['label' => 'مفتاح الإعداد', 'type' => 'text', 'required' => true, 'hint' => 'القيمة التي كتبتها أمام setup_key في ملف config.php.'],
            'name' => ['label' => 'اسمك', 'type' => 'text', 'required' => true, 'max' => 150],
            'email' => ['label' => 'البريد الإلكتروني', 'type' => 'email', 'required' => true],
        ];
    }

    /** @param array<string, string> $errors */
    public function setupForm(Request $request, array $params = [], array $errors = []): Response
    {
        if (!$this->panel->auth->needsSetup()) {
            return $this->panel->notFound();
        }

        return $this->panel->page('setup', 'إنشاء حساب المدير', [
            'isReady' => strlen($this->panel->setupKey) >= self::MIN_SETUP_KEY,
            'fields' => self::setupFields(),
            'values' => Fields::display(self::setupFields(), [], $errors !== [] ? $request->postAll() : null),
            'errors' => $errors,
        ], $errors !== [] ? 422 : 200);
    }

    public function setup(Request $request): Response
    {
        if (!$this->panel->auth->needsSetup() || strlen($this->panel->setupKey) < self::MIN_SETUP_KEY) {
            return $this->panel->notFound();
        }
        if (!$this->panel->limiter->allow('admin_setup', $request->ip(), 10, 900)) {
            return $this->tooMany();
        }
        [$values, $errors] = Fields::read(self::setupFields(), $request->postAll());
        if (!isset($errors['setup_key']) && !hash_equals($this->panel->setupKey, (string) $values['setup_key'])) {
            $errors['setup_key'] = 'المفتاح غير مطابق لملف config.php.';
        }
        $password = $this->newPassword($request, $errors);
        if ($errors !== []) {
            return $this->setupForm($request, [], $errors);
        }
        if (!$this->panel->auth->createFirstAdmin($values['name'], $values['email'], $password)) {
            return $this->panel->notFound();
        }
        $this->panel->audit('setup_completed');

        return $this->panel->redirect('', 'تم إنشاء حساب المدير. احذف الآن قيمة setup_key من ملف config.php.');
    }

    public function loginForm(Request $request, array $params = [], string $error = ''): Response
    {
        if ($this->panel->auth->needsSetup()) {
            return $this->panel->redirect('setup');
        }
        if ($this->panel->auth->user() !== null) {
            return $this->panel->redirect('');
        }

        return $this->panel->page('login', 'تسجيل الدخول', [
            'error' => $error,
            'email' => self::typed($request, 'email'),
        ], $error !== '' ? 422 : 200);
    }

    public function login(Request $request): Response
    {
        $email = mb_strtolower(self::typed($request, 'email'));
        $limiter = $this->panel->limiter;
        if (!$limiter->allow('admin_login_ip', $request->ip(), 20, 900) || !$limiter->allow('admin_login_email', $email, 8, 900)) {
            return $this->tooMany();
        }
        $password = $request->post('password', '');
        if (!is_string($password) || !$this->panel->auth->attempt($email, $password)) {
            return $this->loginForm($request, [], 'البريد الإلكتروني أو كلمة المرور غير صحيحة.');
        }
        $this->panel->audit('login');

        return $this->panel->redirect('');
    }

    public function logout(): Response
    {
        $this->panel->auth->signOut();

        return $this->panel->redirect('login');
    }

    /** @param array<string, string> $errors */
    public function passwordForm(Request $request, array $params = [], array $errors = []): Response
    {
        return $this->panel->page('password', 'تغيير كلمة المرور', ['errors' => $errors], $errors !== [] ? 422 : 200);
    }

    public function password(Request $request): Response
    {
        $userId = (int) $this->userId();
        if (!$this->panel->limiter->allow('admin_password', (string) $userId, 10, 900)) {
            return $this->tooMany();
        }
        $errors = [];
        $current = $request->post('current_password', '');
        $hash = (string) $this->db->value('SELECT password_hash FROM users WHERE id = ?', [$userId]);
        if (!is_string($current) || !password_verify($current, $hash)) {
            $errors['current_password'] = 'كلمة المرور الحالية غير صحيحة.';
        }
        $password = $this->newPassword($request, $errors);
        if ($errors !== []) {
            return $this->passwordForm($request, [], $errors);
        }
        $this->db->update('users', $userId, ['password_hash' => Auth::hash($password)]);
        $this->panel->audit('password_changed', 'users', $userId);
        $this->panel->auth->signIn($userId);

        return $this->panel->redirect('', 'تم تغيير كلمة المرور، وتم تسجيل الخروج من الأجهزة الأخرى.');
    }

    /** @param array<string, string> $errors */
    private function newPassword(Request $request, array &$errors): string
    {
        $password = $request->post('password', '');
        $password = is_string($password) ? $password : '';
        $problem = Auth::passwordProblem($password);
        if ($problem !== null) {
            $errors['password'] = $problem;
        } elseif ($password !== $request->post('password_repeat')) {
            $errors['password_repeat'] = 'كلمتا المرور غير متطابقتين.';
        }

        return $password;
    }

    private function tooMany(): Response
    {
        return $this->panel->message(429, 'محاولات كثيرة', 'انتظر 15 دقيقة ثم أعد المحاولة.');
    }
}
