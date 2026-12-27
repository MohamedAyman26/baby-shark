<?php

declare(strict_types=1);

namespace App\Admin;

use App\Core\Request;
use App\Core\Response;

final class UsersController extends Controller
{
    /** @return array<string, array<string, mixed>> */
    private static function fields(): array
    {
        return [
            'name' => ['label' => 'الاسم', 'type' => 'text', 'required' => true, 'max' => 150],
            'email' => ['label' => 'البريد الإلكتروني', 'type' => 'email', 'required' => true],
            'role' => ['label' => 'الصلاحية', 'type' => 'select', 'required' => true, 'options' => Labels::ROLES, 'default' => 'staff'],
            'is_active' => ['label' => 'يستطيع تسجيل الدخول', 'type' => 'bool', 'default' => 1],
        ];
    }

    public function index(): Response
    {
        return $this->panel->page('users', 'المستخدمون', [
            'rows' => $this->db->rows('SELECT id, name, email, role, is_active, last_login_at FROM users ORDER BY role, name'),
        ]);
    }

    /** @param array<string, string> $errors */
    public function form(Request $request, array $params, array $errors = []): Response
    {
        $isNew = $params['id'] === 'new';
        $user = $isNew ? [] : $this->db->row('SELECT id, name, email, role, is_active FROM users WHERE id = ?', [self::id($params)]);
        if ($user === null) {
            return $this->panel->notFound();
        }

        return $this->panel->page('user', $isNew ? 'إضافة مستخدم' : 'تعديل مستخدم', [
            'user' => $user,
            'fields' => self::fields(),
            'values' => Fields::display(self::fields(), $user, $errors !== [] ? $request->postAll() : null),
            'errors' => $errors,
        ], $errors !== [] ? 422 : 200);
    }

    public function save(Request $request, array $params): Response
    {
        $isNew = $params['id'] === 'new';
        $id = $isNew ? 0 : self::id($params);
        if (!$isNew && $this->db->find('users', $id) === null) {
            return $this->panel->notFound();
        }
        [$values, $errors] = Fields::read(self::fields(), $request->postAll());
        if (!isset($errors['email']) && $this->db->row('SELECT id FROM users WHERE email = ? AND id <> ?', [$values['email'], $id]) !== null) {
            $errors['email'] = 'يوجد حساب بهذا البريد.';
        }
        // Nobody can lock themselves out, so at least one active administrator always remains.
        if ($id === $this->userId() && ($values['role'] !== 'admin' || $values['is_active'] !== 1)) {
            $errors[$values['role'] !== 'admin' ? 'role' : 'is_active'] = 'لا يمكنك إلغاء صلاحيتك أو إيقاف حسابك.';
        }
        $password = $request->post('password', '');
        $password = is_string($password) ? $password : '';
        if ($isNew || $password !== '') {
            $problem = Auth::passwordProblem($password);
            if ($problem !== null) {
                $errors['password'] = $problem;
            } else {
                $values['password_hash'] = Auth::hash($password);
            }
        }
        if ($errors !== []) {
            return $this->form($request, $params, $errors);
        }
        if ($isNew) {
            $id = $this->db->insert('users', $values);
        } else {
            $this->db->update('users', $id, $values);
        }
        $this->panel->audit($isNew ? 'user_created' : 'user_updated', 'users', $id, ['role' => $values['role'], 'active' => $values['is_active']]);
        if ($id === $this->userId() && $password !== '') {
            $this->panel->auth->signIn($id);
        }

        return $this->panel->redirect('users', 'تم حفظ المستخدم.');
    }
}
