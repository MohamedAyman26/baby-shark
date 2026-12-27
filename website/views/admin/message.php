<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Admin\Panel $admin */
/** @var string $title */
/** @var string $text */
?>
<?= $view->render('partials/empty-state', ['title' => $title, 'text' => $text, 'actionLabel' => 'لوحة الإدارة', 'actionHref' => $admin->link()]) ?>
