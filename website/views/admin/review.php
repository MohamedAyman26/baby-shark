<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Admin\Panel $admin */
/** @var list<array<string, mixed>> $trips */
/** @var list<array<string, mixed>> $notes */
/** @var string $title */
?>
<?= $view->render('admin/heading', ['title' => $title, 'lead' => 'أسعار وملاحظات تحتاج تأكيد الشركة.']) ?>
<section class="admin-section stack-md">
    <h2>أسعار غير معتمدة (<?= count($trips) ?>)</h2>
    <?php if ($trips === []): ?><p class="admin-empty">كل الأسعار معتمدة.</p><?php endif; ?>
    <ul class="admin-list">
        <?php foreach ($trips as $trip): ?>
            <li>
                <div>
                    <a href="<?= e($admin->link('trips/' . $trip['id'] . '/prices')) ?>"><strong><?= e($trip['name']) ?></strong></a>
                    <p class="muted"><?= e($trip['problem'] ?? 'راجع الأسعار من الرابط ثم اعتمدها.') ?></p>
                </div>
                <?php if ($trip['problem'] === null): ?>
                    <form method="post" action="<?= e($admin->link('review/trips/' . $trip['id'])) ?>">
                        <?= $csrf->field() ?>
                        <button class="btn btn--secondary" type="submit">اعتماد السعر</button>
                    </form>
                <?php else: ?>
                    <a class="btn btn--outline" href="<?= e($admin->link('trips/' . $trip['id'] . '/prices')) ?>">تعديل الأسعار</a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<section class="admin-section stack-md">
    <h2>ملاحظات تحتاج تأكيدًا (<?= count($notes) ?>)</h2>
    <?php if ($notes === []): ?><p class="admin-empty">لا توجد ملاحظات مفتوحة.</p><?php endif; ?>
    <ul class="admin-list">
        <?php foreach ($notes as $note): ?>
            <li>
                <div>
                    <a href="<?= e($admin->link('trips/' . $note['trip_id'])) ?>"><strong><?= e($note['name']) ?></strong></a>
                    <p><?= e($note['note_ar']) ?></p>
                </div>
                <form method="post" action="<?= e($admin->link('review/notes/' . $note['id'])) ?>">
                    <?= $csrf->field() ?>
                    <button class="btn btn--outline" type="submit" aria-label="اعتماد ملاحظة <?= e($note['name']) ?>">تم التأكد</button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
