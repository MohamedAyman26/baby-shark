<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Admin\Panel $admin */
/** @var array<string, mixed> $customer */
/** @var list<array<string, mixed>> $bookings */
/** @var string $title */

use App\Admin\Labels;
?>
<?= $view->render('admin/heading', [
    'title' => $title,
    'back' => [$admin->link('customers'), 'كل العملاء'],
    'actions' => [['https://wa.me/' . $customer['whatsapp_normalized'], 'مراسلة العميل على واتساب', 'btn--whatsapp']],
]) ?>
<div class="admin-split">
    <section>
        <h2>الحجوزات</h2>
        <?= $view->render('admin/table', [
            'caption' => 'حجوزات العميل', 'empty' => 'لا توجد حجوزات.', 'head' => ['الرقم المرجعي', 'الرحلة', 'التاريخ', 'الحالة'],
            'rows' => array_map(static fn (array $row): array => [
                ['text' => $row['reference'], 'href' => $admin->link('bookings/' . $row['id'])], $row['trip_name'], $row['trip_date'],
                ['text' => Labels::BOOKING_STATUS[$row['status']], 'status' => $row['status']],
            ], $bookings),
        ]) ?>
    </section>
    <form class="admin-box stack-md" method="post" action="<?= e($admin->link('customers/' . $customer['id'])) ?>">
        <h2>ملاحظات داخلية</h2>
        <p><bdi dir="ltr">+<?= e($customer['whatsapp_normalized']) ?></bdi></p>
        <?= $csrf->field() ?>
        <?= $view->render('partials/field', ['name' => 'internal_notes', 'label' => 'ملاحظات الفريق', 'type' => 'textarea', 'value' => $customer['internal_notes'], 'hint' => 'لا تظهر للعميل.', 'attributes' => ['maxlength' => 5000]]) ?>
        <button class="btn btn--outline" type="submit">حفظ الملاحظات</button>
    </form>
</div>
