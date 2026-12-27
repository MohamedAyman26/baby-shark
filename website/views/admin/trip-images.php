<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Services\ImageUrl $imageUrl */
/** @var \App\Admin\Panel $admin */
/** @var array<string, mixed> $trip */
/** @var string $tab */
/** @var list<array<string, mixed>> $images */
/** @var string $title */
?>
<?= $view->render('admin/trip-head', ['admin' => $admin, 'trip' => $trip, 'tab' => $tab, 'title' => $title]) ?>
<form class="admin-form" method="post" enctype="multipart/form-data" action="<?= e($admin->link('trips/' . $trip['id'] . '/images/upload')) ?>">
    <?= $csrf->field() ?>
    <?= $view->render('partials/field', [
        'name' => 'photos[]', 'label' => 'إضافة صور', 'type' => 'file',
        'hint' => 'JPG أو PNG أو WebP حتى 8 ميجابايت للصورة، والأفضل عرض 1600 بكسل. استخدم صور المكان الحقيقي فقط.',
        'attributes' => ['accept' => 'image/jpeg,image/png,image/webp', 'multiple' => 'multiple', 'required' => 'required'],
    ]) ?>
    <button class="btn btn--secondary" type="submit">رفع الصور</button>
</form>
<section class="admin-section stack-md">
    <h2>صور الرحلة</h2>
    <?php if ($images === []): ?>
        <p class="admin-empty">لا توجد صور لهذه الرحلة. تظهر للعملاء علامة الموقع بدلًا منها.</p>
    <?php else: ?>
        <form class="stack-lg" method="post" action="<?= e($admin->link('trips/' . $trip['id'] . '/images')) ?>">
            <?= $csrf->field() ?>
            <ul class="admin-images">
                <?php foreach ($images as $image): ?>
                    <?php $name = static fn (string $key): string => 'images[' . $image['id'] . '][' . $key . ']'; ?>
                    <li class="admin-images__item">
                        <img class="admin-thumb" src="<?= e($imageUrl->resolve((string) $image['file_path'], 480)) ?>" alt="<?= e($image['alt_ar'] ?? 'صورة بدون وصف') ?>" width="480" height="320" loading="lazy">
                        <div class="admin-fields">
                            <?= $view->render('partials/field', ['name' => $name('alt_ar'), 'label' => 'وصف الصورة بالعربية', 'value' => $image['alt_ar'], 'attributes' => ['maxlength' => 255]]) ?>
                            <?= $view->render('partials/field', ['name' => $name('alt_en'), 'label' => 'وصف الصورة بالإنجليزية', 'value' => $image['alt_en'], 'attributes' => ['maxlength' => 255, 'dir' => 'ltr']]) ?>
                            <?= $view->render('partials/field', ['name' => $name('sort_order'), 'label' => 'الترتيب', 'value' => $image['sort_order'], 'attributes' => ['inputmode' => 'numeric', 'dir' => 'ltr']]) ?>
                            <div>
                                <label class="check"><input type="radio" name="cover" value="<?= e($image['id']) ?>"<?= (int) $image['is_cover'] === 1 ? ' checked' : '' ?>><span>صورة الغلاف</span></label>
                                <label class="check"><input type="checkbox" name="<?= e($name('remove')) ?>" value="1"><span>حذف الصورة عند الحفظ</span></label>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <button class="btn btn--secondary" type="submit">حفظ الصور</button>
        </form>
    <?php endif; ?>
</section>
