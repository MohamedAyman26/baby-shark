<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var string $title */
/** @var string $text */
/** @var string|null $actionLabel */
/** @var string|null $actionHref */
?>
<div class="empty-state">
    <span class="empty-state__icon">
        <?= $view->render('partials/icon', ['name' => 'compass', 'class' => 'icon icon--lg']) ?>
    </span>
    <h2 class="empty-state__title"><?= e($title) ?></h2>
    <p class="empty-state__text"><?= e($text) ?></p>
    <?php if (!empty($actionLabel) && !empty($actionHref)): ?>
        <a class="btn btn--secondary" href="<?= e($actionHref) ?>"><?= e($actionLabel) ?></a>
    <?php endif; ?>
</div>
