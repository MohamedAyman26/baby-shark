<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Url $url */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Admin\Panel $admin */
/** @var bool $isReady */
/** @var array<string, array<string, mixed>> $fields */
/** @var array<string, string> $values */
/** @var array<string, string> $errors */
?>
<div class="admin-gate">
    <img src="<?= e($url->asset('img/logo-320.webp')) ?>" width="320" height="213" alt="Baby Shark Travel &amp; Tourism">
    <h1>إنشاء حساب المدير</h1>
    <?php if (!$isReady): ?>
        <?= $view->render('partials/notice', [
            'tone' => 'warning',
            'message' => 'افتح ملف config.php واكتب أمام setup_key نصًا عشوائيًا من 16 حرفًا على الأقل، ثم حدّث هذه الصفحة. هذا يمنع أي شخص غيرك من إنشاء حساب المدير.',
        ]) ?>
    <?php else: ?>
        <form class="stack-md" method="post" action="<?= e($admin->link('setup')) ?>">
            <?= $csrf->field() ?>
            <?= $view->render('admin/fields', ['fields' => $fields, 'values' => $values, 'errors' => $errors]) ?>
            <?= $view->render('admin/password-fields', ['errors' => $errors, 'label' => 'كلمة المرور']) ?>
            <button class="btn btn--secondary btn--full" type="submit">إنشاء الحساب</button>
        </form>
    <?php endif; ?>
</div>
