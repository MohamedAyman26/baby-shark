<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Admin\Panel $admin */
/** @var array<string, mixed> $row */
/** @var array<string, string|int> $details */
/** @var string $title */

use App\Admin\Labels;
?>
<?= $view->render('admin/heading', [
    'title' => $title,
    'back' => [$admin->link('requests'), 'كل الطلبات'],
    'actions' => [['https://wa.me/' . $row['whatsapp_normalized'], 'مراسلة العميل على واتساب', 'btn--whatsapp']],
]) ?>
<div class="admin-split">
    <?= $view->render('partials/details-list', [
        'details' => array_map(static fn (string $label, mixed $value): array => ['label' => $label, 'value' => (string) $value], array_keys($details), $details),
    ]) ?>
    <form class="admin-box stack-md" method="post" action="<?= e($admin->link('requests/' . $row['id'])) ?>">
        <h2>متابعة الطلب</h2>
        <?= $csrf->field() ?>
        <?= $view->render('partials/field', ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'value' => $row['status'], 'choices' => Labels::REQUEST_STATUS]) ?>
        <?= $view->render('partials/field', ['name' => 'internal_notes', 'label' => 'ملاحظات الفريق', 'type' => 'textarea', 'value' => $row['internal_notes'], 'hint' => 'لا تظهر للعميل.', 'attributes' => ['maxlength' => 5000]]) ?>
        <button class="btn btn--secondary" type="submit">حفظ</button>
    </form>
</div>
