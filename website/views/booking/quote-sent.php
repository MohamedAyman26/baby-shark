<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var list<array{label: string, value: string}> $details */
/** @var string|null $whatsappHref */
/** @var array<string, mixed> $siteSettings */
/** @var array<string, mixed> $seo */

$canSend = is_string($whatsappHref) && $whatsappHref !== '';

ob_start();
?>
<div class="container section--tight">
    <div class="form-page">
        <h1 class="page-title"><?= e($lang->get('quote_sent_title')) ?></h1>
        <p class="page-lead"><?= e($lang->get($canSend ? 'booking_received_next' : 'booking_received_contact')) ?></p>
        <?php if ($canSend): ?>
            <a class="btn btn--whatsapp" href="<?= e($whatsappHref) ?>" target="_blank" rel="noopener noreferrer">
                <?= $view->render('partials/icon', ['name' => 'message', 'class' => 'icon icon--sm']) ?>
                <span><?= e($lang->get('booking_whatsapp_complete')) ?></span>
            </a>
        <?php endif; ?>
        <?= $view->render('partials/details-list', ['details' => $details]) ?>
        <a class="btn btn--outline" href="<?= e($url->localized('trips', $lang->locale())) ?>"><?= e($lang->get('not_found_trips_cta')) ?></a>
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
