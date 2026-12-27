<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Request $request */
/** @var \App\Core\Csrf $csrf */
/** @var \App\Admin\Panel $admin */
/** @var array<string, mixed> $resource */
/** @var array<string, mixed> $row */
/** @var bool $isNew */
/** @var string $back */
/** @var array<string, string> $values */
/** @var array<string, string> $errors */
/** @var list<array<string, mixed>> $children */
/** @var string $title */

$self = $admin->link('data/' . $resource['name'] . '/' . ($isNew ? 'new' : $row['id']))
    . ($isNew && $resource['parent'] !== null ? '?parent=' . $row[$resource['parent']] : '');
?>
<?= $view->render('admin/heading', [
    'title' => $title,
    'back' => [$admin->link($back), 'رجوع إلى القائمة'],
    'actions' => !$isNew && $resource['name'] === 'rooms' ? [[$admin->link('rooms/' . $row['id'] . '/availability'), 'توافر الغرفة']] : [],
]) ?>
<?= $view->render('admin/error-summary', ['errors' => $errors]) ?>
<form class="admin-form" method="post" action="<?= e($self) ?>" enctype="multipart/form-data">
    <?= $csrf->field() ?>
    <?= $view->render('admin/fields', ['fields' => $resource['fields'], 'values' => $values, 'errors' => $errors]) ?>
    <button class="btn btn--secondary" type="submit">حفظ</button>
</form>
<?php foreach ($children as $child): ?>
    <section class="admin-section stack-md">
        <h2><?= e($child['title']) ?></h2>
        <?= $view->render('admin/records-table', ['admin' => $admin, 'resource' => $child, 'parentId' => $child['parent_id']]) ?>
    </section>
<?php endforeach; ?>
<?php if (!$isNew && $resource['deletable']): ?>
    <form class="admin-section" method="post" action="<?= e($admin->link('data/' . $resource['name'] . '/' . $row['id'] . '/delete')) ?>" data-confirm="سيتم حذف هذا السجل نهائيًا ولا يمكن استرجاعه. هل تريد الحذف؟">
        <?= $csrf->field() ?>
        <button class="btn btn--danger" type="submit">حذف نهائي</button>
    </form>
<?php endif; ?>
