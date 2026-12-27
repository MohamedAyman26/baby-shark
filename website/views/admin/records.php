<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Admin\Panel $admin */
/** @var array<string, mixed> $resource */
/** @var string $title */
?>
<?= $view->render('admin/heading', [
    'title' => $title,
    'actions' => $resource['creatable'] ? [[$admin->link('data/' . $resource['name'] . '/new'), $resource['add'], 'btn--secondary']] : [],
]) ?>
<?= $view->render('admin/records-table', ['admin' => $admin, 'resource' => $resource]) ?>
