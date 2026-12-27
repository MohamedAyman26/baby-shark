<?php

declare(strict_types=1);

/** @var string $title */
/** @var string|null $lead */
/** @var array{0: string, 1: string}|null $back link and label */
/** @var list<array{0: string, 1: string, 2?: string}>|null $actions link, label, button style */
?>
<div class="admin-head">
    <div>
        <?php if (!empty($back)): ?><a class="admin-head__back" href="<?= e($back[0]) ?>"><?= e($back[1]) ?></a><?php endif; ?>
        <h1><?= e($title) ?></h1>
        <?php if (!empty($lead)): ?><p class="muted"><?= e($lead) ?></p><?php endif; ?>
    </div>
    <?php if (!empty($actions)): ?>
        <div class="admin-head__actions">
            <?php foreach ($actions as $action): ?>
                <a class="btn <?= e($action[2] ?? 'btn--outline') ?>" href="<?= e($action[0]) ?>"><?= e($action[1]) ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
