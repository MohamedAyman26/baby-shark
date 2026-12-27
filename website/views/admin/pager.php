<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Admin\Panel $admin */
/** @var string $path */
/** @var int $page */
/** @var int $pages */
/** @var array<string, string> $filters */
?>
<?= $view->render('partials/pagination', [
    'page' => $page, 'totalPages' => $pages, 'baseUrl' => $admin->link($path), 'basePath' => '',
    'queryParams' => array_filter($filters, static fn (string $value): bool => $value !== ''),
]) ?>
