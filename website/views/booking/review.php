<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var \App\Core\Csrf $csrf */
/** @var string $honeypot */
/** @var array<string, mixed> $trip */
/** @var list<array{label: string, value: string}> $details */
/** @var string $whatsapp */
/** @var array<string, mixed> $price */
/** @var list<array<string, string>> $priceLines */
/** @var list<string> $totals */
/** @var list<string> $priceNotes */
/** @var bool $priceChanged */
/** @var bool $draftChanged */
/** @var array{type: string, text: string} $cancellation */
/** @var array<string, bool>|null $consents */
/** @var string $reviewToken */
/** @var array<string, mixed> $siteSettings */
/** @var array<string, mixed> $seo */

$locale = $lang->locale();
$editUrl = $url->localized('book/' . $trip['slug'], $locale);
$details[] = ['label' => $lang->get('booking_label_whatsapp'), 'value' => $whatsapp];

$link = static fn (string $path, string $key): string => '<a href="' . e($url->localized($path, $locale))
    . '" target="_blank" rel="noopener">' . e($lang->get($key)) . '</a>';
$termsLabel = strtr(e($lang->get('booking_consent_terms')), [
    ':terms' => $link('terms', 'booking_terms_link'),
    ':cancellation' => $link('cancellation', 'booking_cancellation_link'),
]);
$consentFields = ['consent_terms' => $termsLabel];
if ($cancellation['type'] === 'non_refundable') {
    $consentFields['consent_non_refundable'] = e($lang->get('booking_consent_non_refundable'));
}

ob_start();
?>
<div class="container section--tight">
    <h1 class="page-title"><?= e($lang->get('booking_review_title')) ?></h1>
    <p class="muted page-lead"><?= e($lang->get('booking_review_lead')) ?></p>

    <?php if ($priceChanged || $draftChanged): ?>
        <?= $view->render('partials/notice', [
            'title' => null,
            'message' => $lang->get($priceChanged ? 'booking_price_changed' : 'booking_draft_changed'),
            'tone' => 'warning',
        ]) ?>
    <?php endif; ?>

    <div class="booking-layout">
        <div class="stack-lg">
            <?= $view->render('partials/details-list', ['details' => $details]) ?>
            <a class="btn btn--outline" href="<?= e($editUrl) ?>"><?= e($lang->get('booking_edit')) ?></a>
        </div>

        <form
            class="booking-summary"
            method="post"
            action="<?= e($url->localized('book/' . $trip['slug'] . '/confirm', $locale)) ?>"
            data-single-submit
        >
            <?= $view->render('partials/form-guard', ['csrf' => $csrf, 'honeypot' => $honeypot]) ?>
            <input type="hidden" name="review" value="<?= e($reviewToken) ?>">

            <h2 class="booking-summary__title"><?= e($lang->get('price_summary_title')) ?></h2>
            <?= $view->render('booking/price-summary', [
                'price' => $price,
                'priceLines' => $priceLines,
                'totals' => $totals,
                'priceNotes' => $priceNotes,
                'priceErrors' => [],
            ]) ?>
            <p class="booking-summary__note"><?= e($lang->get('price_pay_note')) ?></p>

            <div class="consents">
                <h2 class="booking-summary__title"><?= e($lang->get('booking_consent_heading')) ?></h2>
                <p><?= e($cancellation['text']) ?></p>
                <?php foreach ($consentFields as $field => $labelHtml): ?>
                    <?php $isMissing = $consents !== null && !$consents[$field]; ?>
                    <div>
                        <label class="check">
                            <input
                                type="checkbox"
                                name="<?= e($field) ?>"
                                value="1"
                                required
                                aria-describedby="<?= e($field) ?>-error"
                                <?= $isMissing ? 'aria-invalid="true"' : '' ?>
                                <?= !empty($consents[$field]) ? 'checked' : '' ?>
                            >
                            <span><?= $labelHtml ?></span>
                        </label>
                        <p class="field__error" id="<?= e($field) ?>-error"<?= $isMissing ? '' : ' hidden' ?>><?= e($lang->get('booking_consent_required')) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="btn btn--book btn--full"><?= e($lang->get('booking_confirm')) ?></button>
        </form>
    </div>
</div>
<?php
$content = (string) ob_get_clean();
echo $view->render('layouts/main', [
    'content' => $content,
    'seo' => $seo,
    'siteSettings' => $siteSettings,
    'extraCss' => ['css/booking.css'],
    'loadBookingJs' => true,
    'hideFab' => true,
]);
