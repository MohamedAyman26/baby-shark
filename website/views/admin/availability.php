<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Admin\Panel $admin */
/** @var array<string, mixed> $room */
/** @var array<string, array<string, mixed>> $fields */
/** @var array<string, string> $values */
/** @var array<string, string> $errors */
/** @var list<array<string, mixed>> $days */
/** @var string $title */
?>
<?= $view->render('admin/heading', [
    'title' => $title,
    'lead' => $room['hotel_name'] . '. التوافر لمعلومات الفريق فقط، ولا يؤكد أي طلب تلقائيًا.',
    'back' => [$admin->link('data/hotels/' . $room['hotel_id']), 'رجوع إلى الفندق'],
]) ?>
<form class="admin-form" method="post" action="<?= e($admin->link('rooms/' . $room['id'] . '/availability')) ?>">
    <?= $csrf->field() ?>
    <?= $view->render('admin/fields', ['fields' => $fields, 'values' => $values, 'errors' => $errors]) ?>
    <button class="btn btn--secondary" type="submit">تحديث الفترة</button>
</form>
<section class="admin-section stack-md">
    <h2>الأيام القادمة</h2>
    <?= $view->render('admin/table', [
        'caption' => 'توافر الغرفة', 'empty' => 'لم تُحدَّد أي أيام بعد.', 'head' => ['التاريخ', 'الحالة', 'العدد', 'ملاحظة'],
        'rows' => array_map(static fn (array $day): array => [
            $day['available_date'],
            (int) $day['is_available'] === 1 ? ['text' => 'متاحة', 'status' => 'confirmed'] : ['text' => 'غير متاحة', 'status' => 'cancelled'],
            (string) $day['rooms_count'],
            (string) $day['note'],
        ], $days),
    ]) ?>
</section>
