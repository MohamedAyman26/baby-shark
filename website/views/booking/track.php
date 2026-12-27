<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var \App\Core\Csrf $csrf */
/** @var string $honeypot */
/** @var string $reference */
/** @var string $error */
/** @var array<string, mixed> $siteSettings */
/** @var array<string, mixed> $seo */

ob_start();
?>
<div class="container section--tight">
    <div class="form-page">
        <h1 class="page-title"><?= e($lang->get('track_title')) ?></h1>
        <p class="muted page-lead"><?= e($lang->get('track_lead')) ?></p>
        <?php if ($error !== ''): ?>
            <?= $view->render('partials/notice', ['title' => null, 'message' => $error, 'tone' => 'danger']) ?>
        <?php endif; ?>
        <form method="post" action="<?= e($url->localized('track', $lang->locale())) ?>" class="form-stack">
            <?= $view->render('partials/form-guard', ['csrf' => $csrf, 'honeypot' => $honeypot]) ?>
            <?= $view->render('partials/field', [
                'name' => 'reference',
                'label' => $lang->get('track_reference'),
                'value' => $reference,
                'required' => $lang->get('track_reference'),
                'attributes' => ['autocomplete' => 'off', 'autocapitalize' => 'characters', 'dir' => 'ltr', 'placeholder' => 'BS-XXXXXXXX', 'maxlength' => 32],
            ]) ?>
            <?= $view->render('partials/field', [
                'name' => 'whatsapp',
                'label' => $lang->get('booking_whatsapp'),
                'type' => 'tel',
                'required' => $lang->get('booking_error_phone_required'),
                'attributes' => ['autocomplete' => 'tel', 'dir' => 'ltr', 'maxlength' => 40],
            ]) ?>
            <button type="submit" class="btn btn--secondary"><?= e($lang->get('track_submit')) ?></button>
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
]);
