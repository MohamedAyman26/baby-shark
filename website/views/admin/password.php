<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Admin\Panel $admin */
/** @var array<string, string> $errors */
/** @var string $title */
?>
<?= $view->render('admin/heading', ['title' => $title]) ?>
<form class="admin-form admin-form--narrow" method="post" action="<?= e($admin->link('password')) ?>">
    <?= $csrf->field() ?>
    <?= $view->render('partials/field', ['name' => 'current_password', 'label' => 'كلمة المرور الحالية', 'type' => 'password', 'error' => $errors['current_password'] ?? '', 'attributes' => ['autocomplete' => 'current-password', 'dir' => 'ltr']]) ?>
    <?= $view->render('admin/password-fields', ['errors' => $errors, 'label' => 'كلمة المرور الجديدة']) ?>
    <button class="btn btn--secondary" type="submit">تغيير كلمة المرور</button>
</form>
