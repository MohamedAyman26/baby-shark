<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Admin\Panel $admin */
/** @var list<array<string, mixed>> $rows */
/** @var string $title */
?>
<?= $view->render('admin/heading', ['title' => $title, 'actions' => [[$admin->link('users/new'), 'إضافة مستخدم', 'btn--secondary']]]) ?>
<?= $view->render('admin/table', [
    'caption' => $title, 'empty' => '', 'head' => ['الاسم', 'البريد', 'الصلاحية', 'مفعّل', 'آخر دخول'],
    'rows' => array_map(static fn (array $row): array => [
        ['text' => $row['name'], 'href' => $admin->link('users/' . $row['id'])],
        $row['email'],
        $row['role'] === 'admin' ? 'مدير' : 'موظف',
        (int) $row['is_active'] === 1 ? 'نعم' : 'لا',
        $row['last_login_at'] !== null ? substr((string) $row['last_login_at'], 0, 16) : 'لم يدخل بعد',
    ], $rows),
]) ?>
