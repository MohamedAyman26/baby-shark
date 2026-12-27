<?php

declare(strict_types=1);

use App\Services\PriceService;

/** @var \App\Core\Lang $lang */
/** @var string $priceStatus */
/** @var list<array{audience: string, currency: string, amount: float, unit: string}> $fromPrices */

$locale = $lang->locale();
$isReady = ($priceStatus ?? 'ready') === 'ready' && !empty($fromPrices);
?>
<div class="price-label">
    <?php if (!$isReady): ?>
        <span class="price-label__quote"><?= e($lang->get('quote_on_request')) ?></span>
    <?php else: ?>
        <?php foreach ($fromPrices as $fp): ?>
            <?php
            $money = PriceService::formatMoney((float) $fp['amount'], (string) $fp['currency'], $locale);
            $aud = (string) ($fp['audience'] ?? 'all');
            ?>
            <div class="price-label__line">
                <?php if ($aud === 'egyptian'): ?>
                    <?= e($lang->get('from_for_egyptians', ['price' => $money])) ?>
                <?php elseif ($aud === 'foreign_arab'): ?>
                    <?= e($lang->get('from_for_foreign_arab', ['price' => $money])) ?>
                <?php else: ?>
                    <span class="price-label__prefix"><?= e($lang->get('from_label')) ?></span>
                    <span class="price-label__amount"><bdi><?= e($money) ?></bdi></span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
