<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Admin\Panel $admin */
/** @var list<array<string, mixed>> $rows */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var array<string, string> $filters */
/** @var string $title */

use App\Admin\Labels;
?>
<?= $view->render('admin/heading', ['title' => $title, 'lead' => 'عدد النتائج: ' . $total]) ?>
<form class="admin-filter" method="get" action="<?= e($admin->link('requests')) ?>">
    <?= $view->render('partials/field', ['name' => 'q', 'label' => 'الرقم أو الاسم أو واتساب', 'type' => 'search', 'value' => $filters['q']]) ?>
    <?= $view->render('partials/field', ['name' => 'type', 'label' => 'النوع', 'type' => 'select', 'value' => $filters['type'], 'choices' => ['' => 'كل الأنواع'] + Labels::REQUEST_TYPES]) ?>
    <?= $view->render('partials/field', ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'value' => $filters['status'], 'choices' => ['' => 'كل الحالات'] + Labels::REQUEST_STATUS]) ?>
    <button class="btn btn--outline" type="submit">بحث</button>
</form>
<?= $view->render('admin/table', [
    'caption' => $title,
    'empty' => array_filter($filters) === [] ? 'لا توجد طلبات بعد.' : 'لا توجد طلبات بهذا البحث.',
    'head' => ['الرقم المرجعي', 'النوع', 'العميل', 'التاريخ المطلوب', 'وصل في', 'الحالة'],
    'rows' => array_map(static fn (array $row): array => [
        ['text' => $row['reference'], 'href' => $admin->link('requests/' . $row['id'])],
        Labels::REQUEST_TYPES[$row['request_type']],
        $row['customer_name'],
        (string) $row['preferred_date'],
        substr((string) $row['created_at'], 0, 16),
        ['text' => Labels::REQUEST_STATUS[$row['status']], 'status' => $row['status'] === 'new' ? 'pending' : $row['status']],
    ], $rows),
]) ?>
<?= $view->render('admin/pager', ['admin' => $admin, 'path' => 'requests', 'page' => $page, 'pages' => $pages, 'filters' => $filters]) ?>
