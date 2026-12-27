<?php

declare(strict_types=1);

/** One record type from Resources, with an edit link on the first column and an add button. */
/** @var \App\Core\View $view */
/** @var \App\Admin\Panel $admin */
/** @var array<string, mixed> $resource */
/** @var int|null $parentId */

$labels = array_keys($resource['columns']);
$rows = [];
foreach ($resource['rows'] as $row) {
    $cells = array_map(static fn (callable $value): string => $value($row), array_values($resource['columns']));
    $cells[0] = ['text' => $cells[0], 'href' => $admin->link('data/' . $resource['name'] . '/' . $row['id'])];
    $rows[] = $cells;
}
$addLink = $admin->link('data/' . $resource['name'] . '/new') . (isset($parentId) ? '?parent=' . $parentId : '');
?>
<?= $view->render('admin/table', [
    'head' => $labels,
    'rows' => $rows,
    'caption' => $resource['title'],
    'empty' => 'لا يوجد شيء هنا بعد.',
]) ?>
<?php if (isset($parentId) && $resource['creatable']): ?>
    <a class="btn btn--outline" href="<?= e($addLink) ?>"><?= $view->render('partials/icon', ['name' => 'plus']) ?><?= e($resource['add']) ?></a>
<?php endif; ?>
