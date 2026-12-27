<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Admin\Panel $admin */
/** @var list<array<string, mixed>> $rows */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var array<string, string> $filters */
/** @var list<array<string, mixed>> $trips */
/** @var string $title */

use App\Admin\Labels;
use App\Services\PriceService;

$query = array_filter($filters, static fn (string $value): bool => $value !== '');
$money = static fn (?string $totals): string => implode(' + ', array_map(
    static function (string $part): string {
        [$amount, $currency] = explode(' ', $part);

        return PriceService::formatMoney((float) $amount, $currency, 'ar');
    },
    $totals !== null && $totals !== '' ? explode('|', $totals) : []
));
?>
<?= $view->render('admin/heading', [
    'title' => $title,
    'lead' => 'عدد النتائج: ' . $total,
    'actions' => $admin->auth->isAdmin() ? [[$admin->link('bookings/export') . ($query !== [] ? '?' . http_build_query($query) : ''), 'تصدير CSV']] : [],
]) ?>
<form class="admin-filter" method="get" action="<?= e($admin->link('bookings')) ?>">
    <?= $view->render('partials/field', ['name' => 'q', 'label' => 'الرقم أو الاسم أو واتساب', 'type' => 'search', 'value' => $filters['q']]) ?>
    <?= $view->render('partials/field', ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'value' => $filters['status'], 'choices' => ['' => 'كل الحالات'] + Labels::BOOKING_STATUS]) ?>
    <?= $view->render('partials/field', ['name' => 'trip', 'label' => 'الرحلة', 'type' => 'select', 'value' => $filters['trip'], 'choices' => ['' => 'كل الرحلات'] + array_column($trips, 'name', 'id')]) ?>
    <?= $view->render('partials/field', ['name' => 'from', 'label' => 'تاريخ الرحلة من', 'type' => 'date', 'value' => $filters['from']]) ?>
    <?= $view->render('partials/field', ['name' => 'to', 'label' => 'إلى', 'type' => 'date', 'value' => $filters['to']]) ?>
    <button class="btn btn--outline" type="submit">بحث</button>
</form>
<?= $view->render('admin/table', [
    'caption' => $title,
    'empty' => $query === [] ? 'لا توجد حجوزات بعد. كل حجز جديد من الموقع يظهر هنا.' : 'لا توجد حجوزات بهذا البحث.',
    'head' => ['الرقم المرجعي', 'العميل', 'الرحلة', 'تاريخ الرحلة', 'الأفراد', 'السعر', 'الحالة'],
    'rows' => array_map(static fn (array $row): array => [
        ['text' => $row['reference'], 'href' => $admin->link('bookings/' . $row['id'])],
        $row['customer_name'],
        $row['trip_name'],
        $row['trip_date'],
        $row['adults_count'] . ((int) $row['children'] > 0 ? ' + ' . $row['children'] . ' أطفال' : ''),
        $row['price_status'] === 'ok' ? $money($row['totals']) : 'يحتاج تسعيرًا',
        ['text' => Labels::BOOKING_STATUS[$row['status']], 'status' => $row['status']],
    ], $rows),
]) ?>
<?= $view->render('admin/pager', ['admin' => $admin, 'path' => 'bookings', 'page' => $page, 'pages' => $pages, 'filters' => $filters]) ?>
