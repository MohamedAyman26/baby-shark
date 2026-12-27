<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var string $content */
/** @var array<string, mixed> $siteSettings */
/** @var bool $hasMobileBookingBar */
/** @var bool $hideFab pages with their own WhatsApp action or sticky form bar */

$whatsappHref = is_string($siteSettings['whatsapp_href'] ?? null) ? $siteSettings['whatsapp_href'] : '';
$showFab = $whatsappHref !== '' && empty($hideFab);
$bodyClasses = [];
if ($showFab) {
    $bodyClasses[] = 'has-whatsapp-fab';
}
if (!empty($hasMobileBookingBar)) {
    $bodyClasses[] = 'has-mobile-booking-bar';
}
?><!DOCTYPE html>
<html lang="<?= e($lang->locale()) ?>" dir="<?= e($lang->dir()) ?>">
<?= $view->render('partials/head', [
    'seo' => $seo ?? [],
    'siteSettings' => $siteSettings ?? [],
    'loadFilterJs' => $loadFilterJs ?? false,
    'loadGalleryJs' => $loadGalleryJs ?? false,
    'extraCss' => $extraCss ?? [],
    'loadBookingJs' => $loadBookingJs ?? false,
]) ?>
<body<?= $bodyClasses !== [] ? ' class="' . e(implode(' ', $bodyClasses)) . '"' : '' ?>>
    <a class="skip-link" href="#main-content"><?= e($lang->get('skip_to_content')) ?></a>

    <?= $view->render('partials/header', [
        'siteSettings' => $siteSettings ?? [],
    ]) ?>

    <main id="main-content" tabindex="-1">
        <?= $content ?>
    </main>

    <?= $view->render('partials/footer', [
        'siteSettings' => $siteSettings ?? [],
    ]) ?>

    <?php if ($showFab): ?>
        <a
            class="whatsapp-fab"
            href="<?= e($whatsappHref) ?>"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="<?= e($lang->get('whatsapp_fab_label')) ?>"
        >
            <?= $view->render('partials/icon', ['name' => 'message', 'class' => 'icon icon--lg']) ?>
        </a>
    <?php endif; ?>
</body>
</html>
