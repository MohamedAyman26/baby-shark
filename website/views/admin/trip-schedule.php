<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Admin\Panel $admin */
/** @var array<string, mixed> $trip */
/** @var string $tab */
/** @var list<string> $days */
/** @var list<string> $quoteDays */
/** @var list<array<string, mixed>> $zones */
/** @var array<string, mixed> $slots */
/** @var string $title */

use App\Admin\Labels;

$dayBoxes = static function (string $name, array $checked): void {
    foreach (Labels::WEEKDAYS as $code => $label) {
        printf(
            '<label class="check"><input type="checkbox" name="%s[]" value="%s"%s><span>%s</span></label>',
            e($name),
            e($code),
            in_array($code, $checked, true) ? ' checked' : '',
            e($label)
        );
    }
};
?>
<?= $view->render('admin/trip-head', ['admin' => $admin, 'trip' => $trip, 'tab' => $tab, 'title' => $title]) ?>
<form class="admin-form" method="post" action="<?= e($admin->link('trips/' . $trip['id'] . '/schedule')) ?>">
    <?= $csrf->field() ?>
    <fieldset class="field choice-field">
        <legend class="field__label">أيام الرحلة</legend>
        <label class="check"><input type="checkbox" name="is_daily" value="1"<?= (int) $trip['is_daily'] === 1 ? ' checked' : '' ?>><span>كل يوم</span></label>
        <p class="field__hint">لو أزلت «كل يوم» تُستخدم الأيام المختارة هنا فقط.</p>
        <div class="admin-checks"><?php $dayBoxes('days', $days); ?></div>
    </fieldset>
    <fieldset class="field choice-field">
        <legend class="field__label">أيام بعرض سعر فقط</legend>
        <p class="field__hint">في هذه الأيام يطلب العميل السعر بدل الحجز المباشر.</p>
        <div class="admin-checks"><?php $dayBoxes('quote_days', $quoteDays); ?></div>
    </fieldset>
    <div class="admin-fields">
        <?= $view->render('partials/field', ['name' => 'requires_advance_days', 'label' => 'الحجز قبل الرحلة بعدد أيام', 'value' => $trip['requires_advance_days'], 'hint' => 'صفر = يمكن الحجز في نفس اليوم.', 'attributes' => ['inputmode' => 'numeric', 'dir' => 'ltr']]) ?>
    </div>
    <?php if ($zones !== []): ?>
        <h2>النقل من المناطق</h2>
        <div class="admin-fields">
            <?php foreach ($zones as $zone): ?>
                <?= $view->render('partials/field', ['name' => 'zones[' . $zone['id'] . ']', 'label' => $zone['name_ar'], 'type' => 'select', 'value' => $zone['rule_type'], 'choices' => Labels::ZONE_RULES]) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <button class="btn btn--secondary" type="submit">حفظ الأيام والمناطق</button>
</form>
<section class="admin-section stack-md">
    <h2>المواعيد</h2>
    <?= $view->render('admin/records-table', ['admin' => $admin, 'resource' => $slots, 'parentId' => (int) $trip['id']]) ?>
</section>
