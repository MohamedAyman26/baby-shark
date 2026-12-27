<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Admin\Panel $admin */
/** @var list<array<string, mixed>> $rows */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $search */
/** @var string $title */
?>
<?= $view->render('admin/heading', [
    'title' => $title,
    'lead' => 'عدد النتائج: ' . $total,
    'actions' => $admin->auth->isAdmin() ? [[$admin->link('customers/export') . ($search !== '' ? '?' . http_build_query(['q' => $search]) : ''), 'تصدير CSV']] : [],
]) ?>
<form class="admin-filter" method="get" action="<?= e($admin->link('customers')) ?>">
    <?= $view->render('partials/field', ['name' => 'q', 'label' => 'الاسم أو البريد أو واتساب', 'type' => 'search', 'value' => $search]) ?>
    <button class="btn btn--outline" type="submit">بحث</button>
</form>
<?= $view->render('admin/table', [
    'caption' => $title,
    'empty' => $search === '' ? 'لا يوجد عملاء بعد. يُضاف العميل تلقائيًا مع أول حجز.' : 'لا يوجد عملاء بهذا البحث.',
    'head' => ['العميل', 'واتساب', 'الحجوزات', 'أول حجز'],
    'rows' => array_map(static fn (array $row): array => [
        ['text' => $row['full_name'], 'href' => $admin->link('customers/' . $row['id'])],
        '+' . $row['whatsapp_normalized'],
        (string) $row['bookings'],
        substr((string) $row['created_at'], 0, 10),
    ], $rows),
]) ?>
<?= $view->render('admin/pager', ['admin' => $admin, 'path' => 'customers', 'page' => $page, 'pages' => $pages, 'filters' => ['q' => $search]]) ?>
