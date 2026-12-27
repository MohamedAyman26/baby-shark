<?php

declare(strict_types=1);

/** Title and section links shared by the pages of one trip. */
/** @var \App\Core\View $view */
/** @var \App\Core\Url $url */
/** @var \App\Admin\Panel $admin */
/** @var array<string, mixed> $trip */
/** @var string $tab */
/** @var string $title */

$isPublic = $trip !== [] && $trip['archived_at'] === null && (int) $trip['is_active'] === 1;
$tabs = $trip === [] ? [] : ['content' => ['المحتوى', ''], 'prices' => ['الباقات والأسعار', '/prices'], 'schedule' => ['الأيام والمواعيد', '/schedule'], 'images' => ['الصور', '/images']];
?>
<?= $view->render('admin/heading', [
    'title' => $title,
    'back' => [$admin->link('trips'), 'كل الرحلات'],
    'actions' => $isPublic ? [[$url->localized('trips/' . $trip['slug'], 'ar'), 'عرض في الموقع']] : [],
]) ?>
<?php if ($tabs !== []): ?>
    <nav class="admin-tabs" aria-label="أقسام الرحلة">
        <?php foreach ($tabs as $key => [$label, $path]): ?>
            <a href="<?= e($admin->link('trips/' . $trip['id'] . $path)) ?>"<?= $key === $tab ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>
