<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var array<string, mixed> $trip */
/** @var string|null $variant */
/** @var bool|null $eager loads the photo at once, for the first card on a page */

$locale = $lang->locale();
$href = $url->localized('trips/' . $trip['slug'], $locale);
$isRow = ($variant ?? 'default') === 'row';
$cover = is_array($trip['cover_image'] ?? null) ? $trip['cover_image'] : null;
$sizes = $isRow ? '(min-width: 640px) 176px, 120px' : '(min-width: 1024px) 42vw, (min-width: 640px) 50vw, 100vw';
$isNeedsReview = ($trip['price_status'] ?? 'ready') === 'needs_review';
?>
<article class="trip-card<?= $isRow ? ' trip-card--row' : '' ?>">
    <a class="trip-card__media-link" href="<?= e($href) ?>" aria-hidden="true" tabindex="-1">
        <div class="photo-frame">
            <?php if ($cover !== null): ?>
                <?= $view->render('partials/photo', [
                    'path' => (string) $cover['file_path'],
                    'alt' => (string) $cover['alt'],
                    'sizes' => $sizes,
                    'width' => 960,
                    'height' => 640,
                    'eager' => !empty($eager),
                ]) ?>
            <?php else: ?>
                <?= $view->render('partials/photo-placeholder', ['label' => $lang->get('photo_placeholder_label')]) ?>
            <?php endif; ?>
        </div>
    </a>

    <div class="trip-card__body">
        <div class="trip-card__meta">
            <span class="trip-card__category"><?= e($trip['category_name']) ?></span>
            <?php if (!empty($trip['duration'])): ?>
                <span><?= e($trip['duration']) ?></span>
            <?php endif; ?>
        </div>

        <h3 class="trip-card__title">
            <a href="<?= e($href) ?>"><?= e($trip['name']) ?></a>
        </h3>

        <?php if (!$isRow): ?>
            <p class="trip-card__summary"><?= e($trip['summary']) ?></p>
        <?php endif; ?>

        <div class="trip-card__foot">
            <?= $view->render('partials/price-label', [
                'priceStatus' => (string) $trip['price_status'],
                'fromPrices' => $trip['from_prices'] ?? [],
            ]) ?>

            <a class="btn btn--quiet" href="<?= e($href) ?>">
                <span><?= e($isNeedsReview ? $lang->get('request_quote_cta') : $lang->get('view_trip')) ?></span>
                <?= $view->render('partials/icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm icon--dir']) ?>
            </a>
        </div>
    </div>
</article>
