<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Admin\Panel $admin */
/** @var list<array<string, mixed>> $rows */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var array<string, string> $filters */
/** @var array<int, string> $categories */
/** @var string $title */

$state = static fn (array $row): array => match (true) {
    $row['archived_at'] !== null => ['text' => 'مؤرشفة', 'status' => 'cancelled'],
    (int) $row['is_active'] !== 1 => ['text' => 'مخفية', 'status' => 'closed'],
    $row['price_status'] === 'needs_review' => ['text' => 'بعرض سعر فقط', 'status' => 'pending'],
    default => ['text' => 'متاحة للحجز', 'status' => 'confirmed'],
};
?>
<?= $view->render('admin/heading', ['title' => $title, 'lead' => 'عدد النتائج: ' . $total, 'actions' => [[$admin->link('trips/new'), 'إضافة رحلة', 'btn--secondary']]]) ?>
<form class="admin-filter" method="get" action="<?= e($admin->link('trips')) ?>">
    <?= $view->render('partials/field', ['name' => 'q', 'label' => 'اسم الرحلة', 'type' => 'search', 'value' => $filters['q']]) ?>
    <?= $view->render('partials/field', ['name' => 'category', 'label' => 'القسم', 'type' => 'select', 'value' => $filters['category'], 'choices' => ['' => 'كل الأقسام'] + $categories]) ?>
    <?= $view->render('partials/field', ['name' => 'state', 'label' => 'الحالة', 'type' => 'select', 'value' => $filters['state'], 'choices' => ['' => 'كل الرحلات غير المؤرشفة', 'live' => 'منشورة', 'hidden' => 'مخفية', 'review' => 'سعرها غير معتمد', 'archived' => 'مؤرشفة']]) ?>
    <button class="btn btn--outline" type="submit">بحث</button>
</form>
<?= $view->render('admin/table', [
    'caption' => $title,
    'empty' => 'لا توجد رحلات بهذا البحث.',
    'head' => ['الرحلة', 'القسم', 'الصور', 'الأسعار', 'الحالة'],
    'rows' => array_map(static fn (array $row): array => [
        ['text' => $row['name'], 'href' => $admin->link('trips/' . $row['id'])],
        $row['category'],
        (string) $row['images'],
        ['text' => 'الباقات والأسعار', 'href' => $admin->link('trips/' . $row['id'] . '/prices')],
        $state($row),
    ], $rows),
]) ?>
<?= $view->render('admin/pager', ['admin' => $admin, 'path' => 'trips', 'page' => $page, 'pages' => $pages, 'filters' => $filters]) ?>
