<?php

declare(strict_types=1);

use App\Services\PriceService;

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var \App\Services\ImageUrl $imageUrl */
/** @var \App\Services\PriceService $priceService */
/** @var array<string, mixed> $trip */
/** @var list<array<string, mixed>> $similarTrips */
/** @var string $selectedAudience */
/** @var bool $hasSplitAudience */
/** @var list<array<string, mixed>> $listedOptions */
/** @var array<string, mixed> $formOptions */
/** @var array<string, mixed> $calculatorInput */
/** @var string $quoteApiUrl */
/** @var bool $isNeedsReview */
/** @var string $bookUrl */
/** @var string $quoteUrl */
/** @var array<string, mixed> $siteSettings */

$locale = $lang->locale();
$tripUrl = $url->localized('trips/' . $trip['slug'], $locale);
$images = is_array($trip['images'] ?? null) ? $trip['images'] : [];
$weekdays = is_array($trip['weekdays'] ?? null) ? $trip['weekdays'] : [];
$slots = is_array($trip['slots'] ?? null) ? $trip['slots'] : [];
$program = is_array($trip['program'] ?? null) ? $trip['program'] : [];
$notIncluded = is_array($trip['not_included'] ?? null) ? $trip['not_included'] : [];
$notes = is_array($trip['customer_notes'] ?? null) ? $trip['customer_notes'] : [];
$childRules = is_array($trip['child_rules'] ?? null) ? $trip['child_rules'] : [];
$zoneRules = is_array($trip['zone_rules'] ?? null) ? $trip['zone_rules'] : [];
$quoteWeekdays = is_array($trip['quote_weekdays'] ?? null) ? $trip['quote_weekdays'] : [];

$formatUnitLabel = static function (array $opt) use ($lang): string {
    $parts = [];
    if (($opt['unit'] ?? 'person') === 'group') {
        $max = $opt['max_people'] ?? null;
        $parts[] = $max !== null
            ? $lang->get('per_group_up_to', ['max' => (int) $max])
            : $lang->get('per_group');
    } else {
        $parts[] = $lang->get('per_person');
    }
    if (($opt['condition_code'] ?? null) === 'single_traveler') {
        $parts[] = $lang->get('single_traveler_note');
    }
    return implode(' · ', $parts);
};

$formatNum = static function (float $val): string {
    return rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.');
};

$fromPricesForDisplay = $isNeedsReview
    ? []
    : $priceService->filterFromPricesForAudience($trip['from_prices'] ?? [], $selectedAudience !== '' ? $selectedAudience : null);

$breadcrumbs = [
    ['label' => $lang->get('home'), 'href' => $url->localized('', $locale)],
    ['label' => $lang->get('trips_heading'), 'href' => $url->localized('trips', $locale)],
    ['label' => $trip['category_name'], 'href' => $url->localized('category/' . $trip['category_slug'], $locale)],
    ['label' => $trip['name']],
];

$whatsappHref = is_string($siteSettings['whatsapp_href'] ?? null) ? $siteSettings['whatsapp_href'] : '';
$cancellationCutoff = (string) ($siteSettings['cancellation_cutoff_text'] ?? '');

ob_start();
?>
<div class="container section--tight">
    <?= $view->render('partials/breadcrumb', ['items' => $breadcrumbs]) ?>

    <header class="trip-hero">
        <div class="trip-hero__meta">
            <a class="trip-card__category" href="<?= e($url->localized('category/' . $trip['category_slug'], $locale)) ?>">
                <?= e($trip['category_name']) ?>
            </a>
            <?php if (!empty($trip['duration'])): ?>
                <span class="trip-hero__meta-item">
                    <?= $view->render('partials/icon', ['name' => 'clock', 'class' => 'icon icon--sm']) ?>
                    <span><?= e($trip['duration']) ?></span>
                </span>
            <?php endif; ?>
            <?php if ($trip['is_daily']): ?>
                <span class="trip-hero__meta-item">
                    <?= $view->render('partials/icon', ['name' => 'calendar', 'class' => 'icon icon--sm']) ?>
                    <span><?= e($lang->get('daily')) ?></span>
                </span>
            <?php endif; ?>
        </div>

        <h1><?= e($trip['name']) ?></h1>
        <p class="trip-hero__summary"><?= e($trip['summary']) ?></p>
    </header>

    <div class="trip-layout">
        <div class="stack-lg">
            <?php if ($images !== []): ?>
                <section aria-label="<?= e($lang->get('trip_gallery_label')) ?>" class="gallery" data-gallery>
                    <?php $primary = $images[0]; ?>
                    <figure>
                        <button
                            type="button"
                            class="gallery__trigger"
                            data-gallery-index="0"
                            data-full-src="<?= e($imageUrl->resolve($primary['file_path'], 1600)) ?>"
                            data-caption="<?= e($primary['alt']) ?>"
                            aria-label="<?= e($lang->get('trip_open_lightbox', ['alt' => $primary['alt']])) ?>"
                        >
                            <div class="photo-frame">
                                <?= $view->render('partials/photo', [
                                    'path' => $primary['file_path'],
                                    'alt' => $primary['alt'],
                                    'sizes' => '(min-width: 1024px) 62vw, 100vw',
                                    'eager' => true,
                                    'width' => 1600,
                                    'height' => 1067,
                                ]) ?>
                            </div>
                        </button>
                        <figcaption class="gallery__caption"><?= e($primary['alt']) ?></figcaption>
                    </figure>

                    <?php if (count($images) > 1): ?>
                        <div class="gallery__thumbs">
                            <?php foreach ($images as $idx => $img): ?>
                                <?php if ($idx === 0) { continue; } ?>
                                <button
                                    type="button"
                                    class="gallery__thumb"
                                    data-gallery-index="<?= e($idx) ?>"
                                    data-full-src="<?= e($imageUrl->resolve($img['file_path'], 1600)) ?>"
                                    data-caption="<?= e($img['alt']) ?>"
                                    aria-label="<?= e($lang->get('trip_open_lightbox', ['alt' => $img['alt']])) ?>"
                                >
                                    <div class="photo-frame">
                                        <?= $view->render('partials/photo', [
                                            'path' => $img['file_path'],
                                            'alt' => $img['alt'],
                                            'sizes' => '160px',
                                            'width' => 480,
                                            'height' => 320,
                                        ]) ?>
                                    </div>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php else: ?>
                <?= $view->render('partials/photo-placeholder', ['label' => $lang->get('photo_placeholder_label')]) ?>
            <?php endif; ?>

            <?php if ($isNeedsReview): ?>
                <?= $view->render('partials/notice', [
                    'tone' => 'warning',
                    'title' => $lang->get('trip_needs_review_title'),
                    'message' => $lang->get('trip_needs_review_text'),
                ]) ?>
            <?php endif; ?>

            <section class="trip-section">
                <h2><?= e($lang->get('trip_overview_heading')) ?></h2>
                <p class="measure"><?= e($trip['description']) ?></p>

                <div class="trip-facts">
                    <?php if (!empty($trip['duration'])): ?>
                        <div class="trip-fact">
                            <span class="trip-fact__label"><?= e($lang->get('duration_label')) ?></span>
                            <span class="trip-fact__value"><?= e($trip['duration']) ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($trip['is_daily'] || $weekdays !== []): ?>
                        <div class="trip-fact">
                            <span class="trip-fact__label"><?= e($lang->get('available_days_label')) ?></span>
                            <span class="trip-fact__value">
                                <?php if ($trip['is_daily'] || count($weekdays) === 7): ?>
                                    <?= e($lang->get('daily')) ?>
                                <?php else: ?>
                                    <?= e(implode(', ', array_map(static fn (string $d): string => $lang->get('day_' . $d), $weekdays))) ?>
                                <?php endif; ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <?php if ($slots !== []): ?>
                        <div class="trip-fact">
                            <span class="trip-fact__label"><?= e($lang->get('time_slots_label')) ?></span>
                            <span class="trip-fact__value">
                                <?= e(implode(', ', array_map(static fn (array $s): string => $s['label'], $slots))) ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <?php if ($program !== []): ?>
                <section class="trip-section">
                    <h2><?= e($lang->get('trip_program_heading')) ?></h2>
                    <ul class="trip-list">
                        <?php foreach ($program as $step): ?>
                            <li class="trip-list__item">
                                <span class="trip-list__icon"><?= $view->render('partials/icon', ['name' => 'check', 'class' => 'icon icon--sm']) ?></span>
                                <span><?= e($step) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <?php if ($notIncluded !== []): ?>
                <section class="trip-section">
                    <h2><?= e($lang->get('trip_not_included_heading')) ?></h2>
                    <ul class="trip-list">
                        <?php foreach ($notIncluded as $item): ?>
                            <li class="trip-list__item">
                                <span class="trip-list__icon trip-list__icon--no"><?= $view->render('partials/icon', ['name' => 'minus', 'class' => 'icon icon--sm']) ?></span>
                                <span><?= e($item) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <?php if (!$isNeedsReview && !empty($trip['options'])): ?>
                <section class="trip-section" id="packages">
                    <h2><?= e($lang->get('trip_packages_heading')) ?></h2>

                    <?php if ($hasSplitAudience && $selectedAudience === ''): ?>
                        <form method="get" action="<?= e($tripUrl) ?>#packages" class="audience-form">
                            <p id="audience-question"><?= e($lang->get('audience_required_note')) ?></p>
                            <div class="hero__actions" role="group" aria-labelledby="audience-question">
                                <button type="submit" name="audience" value="egyptian" class="btn btn--outline"><?= e($lang->get('audience_egyptian')) ?></button>
                                <button type="submit" name="audience" value="foreign_arab" class="btn btn--outline"><?= e($lang->get('audience_foreign_arab')) ?></button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th scope="col"><?= e($lang->get('trip_packages_col_tier')) ?></th>
                                        <th scope="col"><?= e($lang->get('trip_packages_col_transfer')) ?></th>
                                        <th scope="col"><?= e($lang->get('trip_packages_col_unit')) ?></th>
                                        <th scope="col"><?= e($lang->get('trip_packages_col_price')) ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($listedOptions as $opt): ?>
                                        <tr>
                                            <td><?= e($lang->get('tier_' . $opt['tier'])) ?></td>
                                            <td><?= e($lang->get('transfer_' . $opt['transfer'])) ?></td>
                                            <td><?= e($formatUnitLabel($opt)) ?></td>
                                            <td class="data-table__price">
                                                <bdi><?= e(PriceService::formatMoney((float) $opt['sale_price'], (string) $opt['currency'], $locale)) ?></bdi>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if ($hasSplitAudience): ?>
                            <a href="<?= e($tripUrl) ?>#packages"><?= e($lang->get('audience_change')) ?></a>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <section class="trip-section">
                <h2><?= e($lang->get('trip_child_policy_heading')) ?></h2>
                <?php if ($trip['child_mode'] === 'not_allowed'): ?>
                    <p><?= e($lang->get('trip_child_not_allowed')) ?></p>
                <?php elseif ($trip['child_mode'] === 'adults_only'): ?>
                    <p><?= e($lang->get('trip_child_adults_only')) ?></p>
                <?php elseif ($trip['child_mode'] === 'rules' && $childRules !== []): ?>
                    <ul class="trip-list">
                        <?php foreach ($childRules as $rule): ?>
                            <?php
                            $from = $formatNum((float) $rule['age_from']);
                            $to = $formatNum((float) $rule['age_to']);
                            if (!$isNeedsReview && $rule['fixed_sale_price'] !== null && $rule['fixed_currency'] !== null) {
                                $priceText = PriceService::formatMoney((float) $rule['fixed_sale_price'], (string) $rule['fixed_currency'], $locale);
                                $line = $lang->get('trip_child_rule_fixed', ['from' => $from, 'to' => $to, 'price' => $priceText]);
                            } elseif ($rule['percent'] !== null && (float) $rule['percent'] == 0.0) {
                                $line = $lang->get('trip_child_rule_free', ['from' => $from, 'to' => $to]);
                            } elseif ($rule['percent'] !== null) {
                                $line = $lang->get('trip_child_rule_percent', ['from' => $from, 'to' => $to, 'percent' => $formatNum((float) $rule['percent'])]);
                            } else {
                                $line = $lang->get('trip_child_manual');
                            }
                            ?>
                            <li class="trip-list__item">
                                <span class="trip-list__icon"><?= $view->render('partials/icon', ['name' => 'info', 'class' => 'icon icon--sm']) ?></span>
                                <span><?= e($line) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="muted"><?= e($lang->get('trip_child_age_10_note')) ?></p>
                <?php else: ?>
                    <p><?= e($lang->get('trip_child_manual')) ?></p>
                <?php endif; ?>

                <?php if ($trip['asks_child_diving']): ?>
                    <p class="muted"><?= e($lang->get('trip_child_diving_note')) ?></p>
                <?php endif; ?>
                <?php if ($trip['asks_child_riding']): ?>
                    <p class="muted"><?= e($lang->get('trip_child_riding_note')) ?></p>
                <?php endif; ?>
            </section>

            <section class="trip-section">
                <h2><?= e($lang->get('trip_cancellation_heading')) ?></h2>
                <?php if ($trip['cancellation'] === 'non_refundable'): ?>
                    <?= $view->render('partials/notice', [
                        'tone' => 'danger',
                        'title' => $lang->get('trip_non_refundable_badge'),
                        'message' => $lang->get('trip_non_refundable_notice'),
                    ]) ?>
                <?php else: ?>
                    <p class="measure">
                        <?= e($cancellationCutoff !== '' ? $cancellationCutoff : $lang->get('trip_standard_cancellation_fallback')) ?>
                    </p>
                <?php endif; ?>
            </section>

            <?php if ($zoneRules !== []): ?>
                <section class="trip-section">
                    <h2><?= e($lang->get('transfer_zone_rules_heading')) ?></h2>
                    <ul class="trip-list">
                        <?php foreach ($zoneRules as $zr): ?>
                            <li class="trip-list__item">
                                <span class="trip-list__icon"><?= $view->render('partials/icon', ['name' => 'map-pin', 'class' => 'icon icon--sm']) ?></span>
                                <span>
                                    <strong><?= e($zr['zone_name']) ?>:</strong>
                                    <?= e($zr['note'] !== '' ? $zr['note'] : $lang->get('zone_rule_' . $zr['rule_type'])) ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <?php if ($notes !== [] || $trip['requires_advance_days'] > 0 || $quoteWeekdays !== []): ?>
                <section class="trip-section">
                    <h2><?= e($lang->get('trip_notes_heading')) ?></h2>
                    <ul class="trip-list">
                        <?php if ($trip['requires_advance_days'] > 0): ?>
                            <li class="trip-list__item">
                                <span class="trip-list__icon"><?= $view->render('partials/icon', ['name' => 'calendar', 'class' => 'icon icon--sm']) ?></span>
                                <span><?= e($lang->get('trip_advance_notice', ['days' => (int) $trip['requires_advance_days']])) ?></span>
                            </li>
                        <?php endif; ?>
                        <?php if ($quoteWeekdays !== []): ?>
                            <li class="trip-list__item">
                                <span class="trip-list__icon"><?= $view->render('partials/icon', ['name' => 'info', 'class' => 'icon icon--sm']) ?></span>
                                <span><?= e($lang->get('trip_quote_weekday_notice', [
                                    'days' => implode(', ', array_map(static fn (string $d): string => $lang->get('day_' . $d), $quoteWeekdays)),
                                ])) ?></span>
                            </li>
                        <?php endif; ?>
                        <?php foreach ($notes as $note): ?>
                            <li class="trip-list__item">
                                <span class="trip-list__icon"><?= $view->render('partials/icon', ['name' => 'info', 'class' => 'icon icon--sm']) ?></span>
                                <span><?= e($note) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>
        </div>

        <aside class="booking-panel" id="booking-panel" aria-label="<?= e($lang->get('trip_panel_heading')) ?>">
            <h2><?= e($lang->get('trip_panel_heading')) ?></h2>

            <?php if ($isNeedsReview): ?>
                <p class="muted"><?= e($lang->get('trip_needs_review_text')) ?></p>
                <a class="btn btn--secondary btn--full" href="<?= e($quoteUrl) ?>">
                    <?= e($lang->get('request_quote_cta')) ?>
                </a>
            <?php else: ?>
                <div class="booking-panel__prices">
                    <?= $view->render('partials/price-label', [
                        'priceStatus' => 'ready',
                        'fromPrices' => $fromPricesForDisplay,
                    ]) ?>
                </div>

                <form
                    class="booking-panel__form"
                    method="get"
                    action="<?= e($bookUrl) ?>"
                    data-price-calculator
                    data-quote-url="<?= e($quoteApiUrl) ?>"
                    data-text-loading="<?= e($lang->get('price_loading')) ?>"
                    data-text-offline="<?= e($lang->get('price_offline')) ?>"
                >
                    <?= $view->render('booking/fields-package', [
                        'trip' => $trip,
                        'input' => $calculatorInput,
                        'options' => $formOptions,
                        'errors' => [],
                    ]) ?>
                    <?= $view->render('booking/fields-people', [
                        'trip' => $trip,
                        'input' => $calculatorInput,
                        'options' => $formOptions,
                        'errors' => [],
                    ]) ?>
                    <?= $view->render('booking/price-summary', [
                        'price' => ['status' => 'incomplete'],
                        'priceLines' => [],
                        'totals' => [],
                        'priceNotes' => [],
                        'priceErrors' => [],
                    ]) ?>
                    <button type="submit" class="btn btn--book btn--full"><?= e($lang->get('trip_book_cta')) ?></button>
                </form>
            <?php endif; ?>

            <?php if ($whatsappHref !== ''): ?>
                <a class="btn btn--whatsapp btn--full" href="<?= e($whatsappHref) ?>" target="_blank" rel="noopener noreferrer">
                    <?= $view->render('partials/icon', ['name' => 'message', 'class' => 'icon icon--sm']) ?>
                    <span><?= e($lang->get('whatsapp_cta')) ?></span>
                </a>
            <?php endif; ?>
        </aside>
    </div>

    <?php if ($similarTrips !== []): ?>
        <section class="section">
            <?= $view->render('partials/section-heading', [
                'heading' => $lang->get('trip_similar_heading'),
            ]) ?>
            <div class="similar-grid">
                <?php foreach ($similarTrips as $sim): ?>
                    <?= $view->render('partials/trip-card', ['trip' => $sim]) ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<div class="mobile-booking-bar">
    <div class="mobile-booking-bar__price">
        <?= $view->render('partials/price-label', [
            'priceStatus' => $isNeedsReview ? 'needs_review' : 'ready',
            'fromPrices' => $fromPricesForDisplay,
        ]) ?>
    </div>
    <?php if ($isNeedsReview): ?>
        <a class="btn btn--secondary" href="<?= e($quoteUrl) ?>"><?= e($lang->get('request_quote_cta')) ?></a>
    <?php else: ?>
        <a class="btn btn--book" href="<?= e($bookUrl) ?>"><?= e($lang->get('trip_book_cta')) ?></a>
    <?php endif; ?>
</div>

<?php if ($images !== []): ?>
    <div
        class="lightbox"
        role="dialog"
        aria-modal="true"
        aria-label="<?= e($lang->get('trip_gallery_label')) ?>"
        hidden
        data-lightbox
    >
        <div class="drawer__backdrop" data-lightbox-close></div>
        <div class="lightbox__panel">
            <div class="lightbox__top">
                <span class="lightbox__counter" data-lightbox-counter>1 / <?= e(count($images)) ?></span>
                <button type="button" class="drawer__close" aria-label="<?= e($lang->get('close')) ?>" data-lightbox-close>
                    <?= $view->render('partials/icon', ['name' => 'x', 'class' => 'icon icon--md']) ?>
                </button>
            </div>
            <img class="lightbox__image" alt="" data-lightbox-img>
            <p class="lightbox__caption" data-lightbox-caption></p>
            <?php if (count($images) > 1): ?>
                <div class="lightbox__controls">
                    <button type="button" class="btn btn--outline" data-lightbox-prev>
                        <?= $view->render('partials/icon', ['name' => 'chevron-left', 'class' => 'icon icon--sm icon--dir']) ?>
                        <span><?= e($lang->get('previous')) ?></span>
                    </button>
                    <button type="button" class="btn btn--outline" data-lightbox-next>
                        <span><?= e($lang->get('next')) ?></span>
                        <?= $view->render('partials/icon', ['name' => 'chevron-right', 'class' => 'icon icon--sm icon--dir']) ?>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php
$content = (string) ob_get_clean();
echo $view->render('layouts/main', [
    'content' => $content,
    'seo' => $seo,
    'siteSettings' => $siteSettings,
    'hasMobileBookingBar' => true,
    'loadGalleryJs' => true,
    'loadBookingJs' => !$isNeedsReview,
]);
