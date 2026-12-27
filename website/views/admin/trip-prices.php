<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Admin\Panel $admin */
/** @var array<string, mixed> $trip */
/** @var string $tab */
/** @var list<array<string, mixed>> $tables */
/** @var array<string, array<string, mixed>> $fields */
/** @var array<string, string> $values */
/** @var array<string, string> $errors */
/** @var float $siteMultiplier */
/** @var string $title */

$isReady = $trip['price_status'] === 'ready';
?>
<?= $view->render('admin/trip-head', ['admin' => $admin, 'trip' => $trip, 'tab' => $tab, 'title' => $title]) ?>
<form class="admin-approval" method="post" action="<?= e($admin->link('review/trips/' . $trip['id'])) ?>">
    <?= $csrf->field() ?>
    <input type="hidden" name="price_status" value="<?= $isReady ? 'needs_review' : 'ready' ?>">
    <p>
        <span class="status status--<?= $isReady ? 'confirmed' : 'pending' ?>"><?= $isReady ? 'السعر معتمد' : 'السعر غير معتمد' ?></span>
        <?= $isReady ? 'العملاء يرون الأسعار ويحجزون بها.' : 'الأسعار مخفية عن العملاء، والرحلة بعرض سعر فقط.' ?>
    </p>
    <button class="btn <?= $isReady ? 'btn--outline' : 'btn--secondary' ?>" type="submit"><?= $isReady ? 'إيقاف الاعتماد' : 'اعتماد السعر' ?></button>
</form>
<?php foreach ($tables as $table): ?>
    <section class="admin-section stack-md">
        <h2><?= e($table['title']) ?></h2>
        <?= $view->render('admin/records-table', ['admin' => $admin, 'resource' => $table, 'parentId' => (int) $trip['id']]) ?>
    </section>
<?php endforeach; ?>
<section class="admin-section stack-md">
    <h2>إعدادات السعر</h2>
    <p class="muted">مُضاعف الموقع الحالي: <?= e((string) $siteMultiplier) ?></p>
    <?= $view->render('admin/error-summary', ['errors' => $errors]) ?>
    <form class="admin-form" method="post" action="<?= e($admin->link('trips/' . $trip['id'] . '/prices')) ?>">
        <?= $csrf->field() ?>
        <?= $view->render('admin/fields', ['fields' => $fields, 'values' => $values, 'errors' => $errors]) ?>
        <button class="btn btn--secondary" type="submit">حفظ إعدادات السعر</button>
    </form>
</section>
