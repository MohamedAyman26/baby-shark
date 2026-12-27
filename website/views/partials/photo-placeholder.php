<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var string|null $label */
?>
<div class="photo-placeholder" role="img" aria-label="<?= e($label ?? $lang->get('photo_placeholder_label')) ?>">
    <span class="photo-placeholder__mark">
        <?= $view->render('partials/icon', ['name' => 'waves', 'class' => 'icon icon--lg']) ?>
    </span>
    <span><?= e($label ?? $lang->get('photo_placeholder_label')) ?></span>
</div>
