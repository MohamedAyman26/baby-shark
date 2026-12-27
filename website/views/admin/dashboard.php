<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Admin\Panel $admin */
/** @var bool $isAdmin */
/** @var string $from */
/** @var string $to */
/** @var array<string, int> $statuses */
/** @var array{bookings: int, requests: int, review: int} $waiting */
/** @var list<array<string, mixed>> $trips */
/** @var list<array<string, mixed>> $months */
/** @var list<array<string, mixed>> $revenue */
/** @var int $unpriced */
/** @var string $title */

use App\Admin\Labels;
use App\Services\PriceService;

$tasks = [
    ['bookings?status=pending', $waiting['bookings'], 'حجوزات تنتظر المراجعة'],
    ['requests?status=new', $waiting['requests'], 'طلبات أسعار جديدة'],
];
if ($isAdmin) {
    $tasks[] = ['review', $waiting['review'], 'أسعار وملاحظات للاعتماد'];
}
?>
<?= $view->render('admin/heading', ['title' => $title]) ?>
<ul class="admin-tasks">
    <?php foreach ($tasks as [$path, $count, $label]): ?>
        <li><a href="<?= e($admin->link($path)) ?>"><strong><?= e($count) ?></strong><span><?= e($label) ?></span></a></li>
    <?php endforeach; ?>
</ul>
<section class="admin-section stack-md">
    <h2>إحصائيات الحجوزات</h2>
    <form class="admin-filter" method="get" action="<?= e($admin->link()) ?>">
        <?= $view->render('partials/field', ['name' => 'from', 'label' => 'من تاريخ الحجز', 'type' => 'date', 'value' => $from]) ?>
        <?= $view->render('partials/field', ['name' => 'to', 'label' => 'إلى', 'type' => 'date', 'value' => $to]) ?>
        <button class="btn btn--outline" type="submit">عرض</button>
    </form>
    <div class="admin-columns">
        <div>
            <h3>حسب الحالة</h3>
            <?= $view->render('admin/table', [
                'caption' => 'الحجوزات حسب الحالة', 'empty' => '', 'head' => ['الحالة', 'العدد'],
                'rows' => array_map(static fn (string $status, int $count): array => [['text' => Labels::BOOKING_STATUS[$status], 'status' => $status], (string) $count], array_keys($statuses), $statuses),
            ]) ?>
        </div>
        <?php if ($isAdmin): ?>
            <div>
                <h3>إيراد الحجوزات المؤكدة</h3>
                <?= $view->render('admin/table', [
                    'caption' => 'الإيراد حسب العملة', 'empty' => 'لا توجد حجوزات مؤكدة بسعر في هذه الفترة.', 'head' => ['العملة', 'الإيراد', 'الحجوزات'],
                    'rows' => array_map(static fn (array $row): array => [$row['currency'], PriceService::formatMoney((float) $row['amount'], $row['currency'], 'ar'), (string) $row['bookings']], $revenue),
                ]) ?>
                <?php if ($unpriced > 0): ?><p class="muted">لا يشمل <?= e($unpriced) ?> من الحجوزات المؤكدة التي لم يُكتب سعرها النهائي.</p><?php endif; ?>
            </div>
        <?php endif; ?>
        <div>
            <h3>أكثر الرحلات طلبًا</h3>
            <?= $view->render('admin/table', [
                'caption' => 'الحجوزات حسب الرحلة', 'empty' => 'لا توجد حجوزات في هذه الفترة.', 'head' => ['الرحلة', 'كل الحجوزات', 'المؤكد'],
                'rows' => array_map(static fn (array $row): array => [$row['name'], (string) $row['total'], (string) $row['confirmed']], $trips),
            ]) ?>
        </div>
        <div>
            <h3>حسب الشهر</h3>
            <?= $view->render('admin/table', [
                'caption' => 'الحجوزات حسب الشهر', 'empty' => 'لا توجد حجوزات في هذه الفترة.', 'head' => ['الشهر', 'كل الحجوزات', 'المؤكد', 'الملغي'],
                'rows' => array_map(static fn (array $row): array => [$row['month'], (string) $row['total'], (string) $row['confirmed'], (string) $row['cancelled']], $months),
            ]) ?>
        </div>
    </div>
</section>
