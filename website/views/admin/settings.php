<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Admin\Panel $admin */
/** @var array<string, array<string, array<string, mixed>>> $groups */
/** @var array<string, string> $values */
/** @var array<string, string> $errors */
/** @var string $title */
?>
<?= $view->render('admin/heading', ['title' => $title, 'lead' => 'أي بيان تتركه فارغًا لا يظهر في الموقع.']) ?>
<?= $view->render('admin/error-summary', ['errors' => $errors]) ?>
<form class="admin-form" method="post" action="<?= e($admin->link('settings')) ?>">
    <?= $csrf->field() ?>
    <?php foreach ($groups as $heading => $fields): ?>
        <section class="admin-section stack-md">
            <h2><?= e($heading) ?></h2>
            <?= $view->render('admin/fields', ['fields' => $fields, 'values' => $values, 'errors' => $errors]) ?>
        </section>
    <?php endforeach; ?>
    <button class="btn btn--secondary" type="submit">حفظ الإعدادات</button>
</form>
