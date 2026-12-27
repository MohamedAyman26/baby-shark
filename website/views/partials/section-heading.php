<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var string $heading */
/** @var string|null $eyebrow */
/** @var string|null $lead */
/** @var string|null $actionLabel */
/** @var string|null $actionHref */

$hasAction = !empty($actionLabel) && !empty($actionHref);
?>
<div class="section-head<?= $hasAction ? ' section-head--split' : '' ?>">
    <div class="stack-sm">
        <?php if (!empty($eyebrow)): ?>
            <p class="section-head__eyebrow"><?= e($eyebrow) ?></p>
        <?php endif; ?>
        <h2 class="section-head__title"><?= e($heading) ?></h2>
        <?php if (!empty($lead)): ?>
            <p class="section-head__lead"><?= e($lead) ?></p>
        <?php endif; ?>
    </div>
    <?php if ($hasAction): ?>
        <a class="btn btn--quiet" href="<?= e($actionHref) ?>">
            <span><?= e($actionLabel) ?></span>
            <?= $view->render('partials/icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm icon--dir']) ?>
        </a>
    <?php endif; ?>
</div>
