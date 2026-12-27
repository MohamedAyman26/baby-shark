<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Admin\Panel $admin */
/** @var array<string, mixed> $booking */
/** @var list<array{label: string, value: string}> $details */
/** @var list<array<string, string>> $priceLines */
/** @var list<string> $totals */
/** @var list<string> $notes */
/** @var bool $needsPrice */
/** @var list<array<string, mixed>> $history */
/** @var array<string, string> $errors */
/** @var string $title */

use App\Admin\Labels;

$base = 'bookings/' . $booking['id'];
$details[] = ['label' => 'واتساب', 'value' => "\u{200E}+" . $booking['whatsapp_normalized']];
$details[] = ['label' => 'لغة العميل', 'value' => $booking['locale'] === 'ar' ? 'العربية' : 'الإنجليزية'];
$details[] = ['label' => 'وقت الحجز', 'value' => (string) $booking['created_at']];
$actions = [['https://wa.me/' . $booking['whatsapp_normalized'], 'مراسلة العميل على واتساب', 'btn--whatsapp']];
if ($booking['customer_id'] !== null) {
    $actions[] = [$admin->link('customers/' . $booking['customer_id']), 'ملف العميل'];
}
?>
<?= $view->render('admin/heading', ['title' => $title, 'back' => [$admin->link('bookings'), 'كل الحجوزات'], 'actions' => $actions]) ?>
<p><span class="status status--<?= e($booking['status']) ?>"><?= e(Labels::BOOKING_STATUS[$booking['status']]) ?></span></p>
<div class="admin-split">
    <div class="stack-lg">
        <?= $view->render('partials/details-list', ['details' => $details]) ?>
        <section class="price-summary">
            <h2>السعر المعروض للعميل</h2>
            <?= $view->render('booking/price-lines', ['priceLines' => $priceLines, 'totals' => $totals, 'notes' => $notes]) ?>
            <?php if ($needsPrice): ?>
                <form class="stack-md" method="post" action="<?= e($admin->link($base . '/price')) ?>">
                    <?= $csrf->field() ?>
                    <p>اكتب السعر النهائي بعد الاتفاق مع العميل. يحل محل السعر أعلاه ويظهر له في صفحة الحجز.</p>
                    <div class="field-row">
                        <?= $view->render('partials/field', ['name' => 'amount', 'label' => 'الإجمالي المتفق عليه', 'error' => $errors['amount'] ?? '', 'attributes' => ['inputmode' => 'decimal', 'dir' => 'ltr', 'required' => 'required']]) ?>
                        <?= $view->render('partials/field', ['name' => 'currency', 'label' => 'العملة', 'type' => 'select', 'choices' => Labels::CURRENCIES]) ?>
                    </div>
                    <button class="btn btn--outline" type="submit">حفظ السعر</button>
                </form>
            <?php endif; ?>
        </section>
    </div>
    <div class="stack-lg">
        <form class="admin-box stack-md" method="post" action="<?= e($admin->link($base . '/status')) ?>">
            <h2>تغيير الحالة</h2>
            <?= $csrf->field() ?>
            <?= $view->render('partials/field', ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'value' => $booking['status'], 'choices' => Labels::BOOKING_STATUS, 'error' => $errors['status'] ?? '']) ?>
            <?= $view->render('partials/field', ['name' => 'note', 'label' => 'سبب التغيير', 'optional' => true, 'hint' => 'يظهر للفريق فقط.', 'attributes' => ['maxlength' => 1000]]) ?>
            <button class="btn btn--secondary" type="submit">حفظ الحالة</button>
        </form>
        <form class="admin-box stack-md" method="post" action="<?= e($admin->link($base . '/notes')) ?>">
            <h2>ملاحظات داخلية</h2>
            <?= $csrf->field() ?>
            <?= $view->render('partials/field', ['name' => 'internal_notes', 'label' => 'ملاحظات الفريق', 'type' => 'textarea', 'value' => $booking['internal_notes'], 'hint' => 'لا تظهر للعميل.', 'attributes' => ['maxlength' => 5000]]) ?>
            <button class="btn btn--outline" type="submit">حفظ الملاحظات</button>
        </form>
        <section class="admin-box">
            <h2>سجل الحجز</h2>
            <ul class="admin-log">
                <?php foreach ($history as $entry): ?>
                    <li>
                        <strong><?= e(Labels::BOOKING_STATUS[$entry['new_status']]) ?></strong>
                        <span class="muted"><bdi><?= e($entry['created_at']) ?></bdi>، <?= e($entry['user_name'] ?? ($entry['old_status'] === null ? 'من الموقع' : 'حساب محذوف')) ?></span>
                        <?php if ($entry['note'] !== null): ?><p><?= nl2br(e($entry['note'])) ?></p><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
</div>
