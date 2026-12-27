<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var array{reference: string, status: string, snapshot: array<string, mixed>} $booking */
/** @var list<array{label: string, value: string}> $details */
/** @var list<array<string, string>> $priceLines */
/** @var list<string> $totals */
/** @var string|null $whatsappHref */
/** @var array<string, mixed> $siteSettings */
/** @var array<string, mixed> $seo */

$locale = $lang->locale();
$status = $booking['status'];
$isPending = $status === 'pending';
$canSend = $isPending && is_string($whatsappHref) && $whatsappHref !== '';

ob_start();
?>
<div class="container section--tight">
    <header class="booking-result">
        <h1 class="page-title"><?= e($isPending
            ? $lang->get('booking_received_title')
            : $lang->get('booking_show_title', ['reference' => $booking['reference']])) ?></h1>
        <p class="booking-result__text"><?= e($lang->get(match (true) {
            $canSend => 'booking_received_next',
            $isPending => 'booking_received_contact',
            default => 'booking_status_' . $status . '_text',
        })) ?></p>
        <?php if ($canSend): ?>
            <a class="btn btn--whatsapp" href="<?= e($whatsappHref) ?>" target="_blank" rel="noopener noreferrer">
                <?= $view->render('partials/icon', ['name' => 'message', 'class' => 'icon icon--sm']) ?>
                <span><?= e($lang->get('booking_whatsapp_complete')) ?></span>
            </a>
        <?php endif; ?>
        <dl class="booking-result__facts">
            <div>
                <dt><?= e($lang->get('booking_label_reference')) ?></dt>
                <dd class="booking-reference"><bdi><?= e($booking['reference']) ?></bdi></dd>
            </div>
            <div>
                <dt><?= e($lang->get('booking_status_label')) ?></dt>
                <dd><span class="status status--<?= e($status) ?>"><?= e($lang->get('booking_status_' . $status)) ?></span></dd>
            </div>
        </dl>
        <p class="muted"><?= e($lang->get('booking_keep_reference')) ?></p>
    </header>

    <div class="booking-layout">
        <section aria-labelledby="details-title">
            <h2 id="details-title"><?= e($lang->get('booking_details_heading')) ?></h2>
            <?= $view->render('partials/details-list', ['details' => $details]) ?>
            <p class="muted booking-result__cancellation"><?= e($booking['snapshot']['cancellation']['text']) ?></p>
        </section>
        <aside class="booking-summary" aria-labelledby="price-title">
            <h2 class="booking-summary__title" id="price-title"><?= e($lang->get('price_summary_title')) ?></h2>
            <?php if ($totals === []): ?>
                <p><?= e($lang->get('booking_price_by_team')) ?></p>
            <?php else: ?>
                <?= $view->render('booking/price-lines', ['priceLines' => $priceLines, 'totals' => $totals]) ?>
            <?php endif; ?>
            <a class="btn btn--outline btn--full" href="<?= e($url->localized('my-bookings', $locale)) ?>"><?= e($lang->get('nav_my_bookings')) ?></a>
        </aside>
    </div>
</div>
<?php
$content = (string) ob_get_clean();
echo $view->render('layouts/main', [
    'content' => $content,
    'seo' => $seo,
    'siteSettings' => $siteSettings,
    'extraCss' => ['css/booking.css'],
    'hideFab' => true,
]);
