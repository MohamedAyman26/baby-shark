<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var string $message */
/** @var string|null $title */
/** @var string|null $tone */

$variant = match ($tone ?? 'info') {
    'danger' => 'notice--danger',
    'success' => 'notice--success',
    'warning' => 'notice--warning',
    default => '',
};
$icon = ($tone ?? 'info') === 'danger' || ($tone ?? 'info') === 'warning' ? 'alert' : 'info';
?>
<div class="notice <?= e($variant) ?>" role="<?= ($tone ?? 'info') === 'danger' ? 'alert' : 'note' ?>">
    <?= $view->render('partials/icon', ['name' => $icon, 'class' => 'icon icon--md']) ?>
    <div>
        <?php if (!empty($title)): ?>
            <strong class="notice__title"><?= e($title) ?></strong>
        <?php endif; ?>
        <span><?= e($message) ?></span>
    </div>
</div>
