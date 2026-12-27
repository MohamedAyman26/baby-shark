<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Admin\Panel $admin */
/** @var array<string, mixed> $user */
/** @var array<string, array<string, mixed>> $fields */
/** @var array<string, string> $values */
/** @var array<string, string> $errors */
/** @var string $title */
?>
<?= $view->render('admin/heading', ['title' => $title, 'back' => [$admin->link('users'), 'كل المستخدمين']]) ?>
<?= $view->render('admin/error-summary', ['errors' => $errors]) ?>
<form class="admin-form" method="post" action="<?= e($admin->link('users/' . ($user['id'] ?? 'new'))) ?>">
    <?= $csrf->field() ?>
    <?= $view->render('admin/fields', ['fields' => $fields, 'values' => $values, 'errors' => $errors]) ?>
    <div class="admin-fields">
        <?= $view->render('partials/field', [
            'name' => 'password', 'label' => $user === [] ? 'كلمة المرور' : 'كلمة مرور جديدة', 'type' => 'password', 'error' => $errors['password'] ?? '',
            'optional' => $user !== [],
            'hint' => $user === [] ? 'لا تقل عن ' . \App\Admin\Auth::MIN_PASSWORD . ' أحرف. أرسلها للمستخدم واطلب منه تغييرها.' : 'اتركها فارغة للإبقاء على الحالية.',
            'attributes' => ['autocomplete' => 'new-password', 'dir' => 'ltr'],
        ]) ?>
    </div>
    <button class="btn btn--secondary" type="submit">حفظ</button>
</form>
