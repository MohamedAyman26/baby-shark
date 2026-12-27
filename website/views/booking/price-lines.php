<?php

declare(strict_types=1);

/**
 * Price breakdown. booking.js rebuilds the same markup from the quote API.
 *
 * @var \App\Core\Lang $lang
 * @var list<array{label: string, detail: string, amount: string}> $priceLines
 * @var list<string> $totals
 * @var list<string> $notes
 */

$notes = $notes ?? [];
?>
<ul class="price-lines" data-price-lines>
    <?php foreach ($priceLines as $line): ?>
        <li class="price-lines__row">
            <span class="price-lines__label"><?= e($line['label']) ?><?php if ($line['detail'] !== ''): ?><small><bdi><?= e($line['detail']) ?></bdi></small><?php endif; ?></span>
            <bdi class="price-lines__amount"><?= e($line['amount']) ?></bdi>
        </li>
    <?php endforeach; ?>
</ul>
<div class="price-total" data-price-total<?= $totals === [] ? ' hidden' : '' ?>>
    <span><?= e($lang->get('price_total')) ?></span>
    <strong data-price-total-value><?php foreach ($totals as $total): ?><bdi><?= e($total) ?></bdi><?php endforeach; ?></strong>
</div>
<ul class="price-notes" data-price-notes>
    <?php foreach ($notes as $note): ?>
        <li><?= e($note) ?></li>
    <?php endforeach; ?>
</ul>
