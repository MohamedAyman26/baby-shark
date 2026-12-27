<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var list<array{reference: string, status: string, trip: string, date: string, href: string}> $bookings */
/** @var array<string, mixed> $siteSettings */
/** @var array<string, mixed> $seo */

$trackUrl = $url->localized('track', $lang->locale());

ob_start();
?>
<div class="container section--tight">
    <h1 class="page-title"><?= e($lang->get('nav_my_bookings')) ?></h1>
    <p class="muted page-lead"><?= e($lang->get('mine_lead')) ?></p>

    <?php if ($bookings === []): ?>
        <div class="empty-state">
            <h2 class="empty-state__title"><?= e($lang->get('mine_empty_title')) ?></h2>
            <p class="empty-state__text"><?= e($lang->get('mine_empty_text')) ?></p>
            <a class="btn btn--secondary" href="<?= e($trackUrl) ?>"><?= e($lang->get('track_title')) ?></a>
        </div>
    <?php else: ?>
        <ul class="booking-list">
            <?php foreach ($bookings as $booking): ?>
                <li class="booking-list__item">
                    <div>
                        <a class="booking-list__trip" href="<?= e($booking['href']) ?>"><?= e($booking['trip']) ?></a>
                        <p class="muted"><?= e($booking['date']) ?> · <bdi><?= e($booking['reference']) ?></bdi></p>
                    </div>
                    <span class="status status--<?= e($booking['status']) ?>"><?= e($lang->get('booking_status_' . $booking['status'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <a class="btn btn--outline" href="<?= e($trackUrl) ?>"><?= e($lang->get('mine_other_booking')) ?></a>
    <?php endif; ?>
</div>
<?php
$content = (string) ob_get_clean();
echo $view->render('layouts/main', [
    'content' => $content,
    'seo' => $seo,
    'siteSettings' => $siteSettings,
    'extraCss' => ['css/booking.css'],
]);
