<?php

declare(strict_types=1);

/** @var list<array{label: string, value: string}> $details */
?>
<dl class="details-list">
    <?php foreach ($details as $row): ?>
        <div class="details-list__row">
            <dt><?= e($row['label']) ?></dt>
            <dd><bdi><?= nl2br(e($row['value'])) ?></bdi></dd>
        </div>
    <?php endforeach; ?>
</dl>
