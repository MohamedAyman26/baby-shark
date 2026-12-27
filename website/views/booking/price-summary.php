<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var array<string, mixed> $price */
/** @var list<array{label: string, detail: string, amount: string}> $priceLines */
/** @var list<string> $totals */
/** @var list<string> $priceNotes */
/** @var list<string> $priceErrors */

$isManual = $price['status'] === 'manual';
?>
<div class="price-summary" data-price-summary aria-live="polite">
    <?= $view->render('booking/price-lines', [
        'priceLines' => $priceLines,
        'totals' => $totals,
        'notes' => $price['status'] === 'ok' ? [] : array_merge($priceErrors, $priceNotes),
    ]) ?>
    <div class="price-summary__manual" data-price-manual<?= $isManual ? '' : ' hidden' ?>>
        <strong><?= e($lang->get('booking_price_by_team')) ?></strong>
        <p><?= e($lang->get('booking_price_by_team_text')) ?></p>
    </div>
    <p class="price-summary__status" data-price-status hidden></p>
</div>
