<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Admin\Panel $admin */
/** @var array<string, mixed> $trip */
/** @var string $tab */
/** @var array<string, array<string, mixed>> $fields */
/** @var array<string, string> $values */
/** @var array<string, string> $errors */
/** @var string $title */

$isArchived = ($trip['archived_at'] ?? null) !== null;
?>
<?= $view->render('admin/trip-head', ['admin' => $admin, 'trip' => $trip, 'tab' => $tab, 'title' => $title]) ?>
<?= $view->render('admin/error-summary', ['errors' => $errors]) ?>
<form class="admin-form" method="post" action="<?= e($admin->link('trips/' . ($trip['id'] ?? 'new'))) ?>">
    <?= $csrf->field() ?>
    <?= $view->render('admin/fields', ['fields' => $fields, 'values' => $values, 'errors' => $errors]) ?>
    <button class="btn btn--secondary" type="submit"><?= $trip === [] ? 'حفظ ومتابعة إلى الأسعار' : 'حفظ' ?></button>
</form>
<?php if ($trip !== []): ?>
    <form class="admin-section stack-md" method="post" action="<?= e($admin->link('trips/' . $trip['id'] . '/archive')) ?>">
        <?= $csrf->field() ?>
        <h2><?= $isArchived ? 'استرجاع الرحلة' : 'أرشفة الرحلة' ?></h2>
        <p class="muted"><?= $isArchived ? 'تعود إلى القائمة وإلى الموقع إذا كانت منشورة.' : 'تختفي من الموقع وتبقى حجوزاتها وأسعارها محفوظة. يمكنك استرجاعها في أي وقت.' ?></p>
        <button class="btn btn--outline" type="submit"><?= $isArchived ? 'استرجاع' : 'أرشفة' ?></button>
    </form>
<?php endif; ?>
