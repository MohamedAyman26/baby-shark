<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Url $url */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Admin\Panel $admin */
/** @var string $email */
/** @var string $error */
?>
<div class="admin-gate">
    <img src="<?= e($url->asset('img/logo-320.webp')) ?>" width="320" height="213" alt="Baby Shark Travel &amp; Tourism">
    <h1>تسجيل الدخول</h1>
    <?php if ($error !== ''): ?><?= $view->render('partials/notice', ['tone' => 'danger', 'message' => $error]) ?><?php endif; ?>
    <form class="stack-md" method="post" action="<?= e($admin->link('login')) ?>">
        <?= $csrf->field() ?>
        <?= $view->render('partials/field', ['name' => 'email', 'label' => 'البريد الإلكتروني', 'type' => 'email', 'value' => $email, 'attributes' => ['autocomplete' => 'username', 'dir' => 'ltr', 'required' => 'required']]) ?>
        <?= $view->render('partials/field', ['name' => 'password', 'label' => 'كلمة المرور', 'type' => 'password', 'attributes' => ['autocomplete' => 'current-password', 'dir' => 'ltr', 'required' => 'required']]) ?>
        <button class="btn btn--secondary btn--full" type="submit">دخول</button>
    </form>
</div>
