<?php

declare(strict_types=1);

/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var array<string, mixed> $seo */
/** @var array<string, mixed> $siteSettings */
/** @var list<string> $extraCss */
/** @var list<string> $extraJs */

$locale = $lang->locale();
$title = (string) ($seo['title'] ?? $lang->get('site_name'));
$description = (string) ($seo['description'] ?? '');
$canonical = (string) ($seo['canonical'] ?? '');
$hreflangEn = (string) ($seo['hreflang_en'] ?? '');
$hreflangAr = (string) ($seo['hreflang_ar'] ?? '');
$ogImage = (string) ($seo['og_image'] ?? '');
$ogType = (string) ($seo['og_type'] ?? 'website');
$noindex = (bool) ($seo['noindex'] ?? ($siteSettings['seo_noindex'] ?? true));
$jsonLd = is_array($seo['json_ld'] ?? null) ? $seo['json_ld'] : null;

$preloadFonts = $locale === 'ar'
    ? ['fonts/alexandria-arabic-400_700.woff2', 'fonts/ibm-plex-sans-arabic-arabic-400.woff2']
    : ['fonts/alexandria-latin-400_700.woff2', 'fonts/figtree-latin-400_700.woff2'];
?><head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <?php if ($description !== ''): ?>
        <meta name="description" content="<?= e($description) ?>">
    <?php endif; ?>
    <?php if ($noindex): ?>
        <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>

    <?php if ($canonical !== ''): ?>
        <link rel="canonical" href="<?= e($canonical) ?>">
    <?php endif; ?>
    <?php if ($hreflangEn !== ''): ?>
        <link rel="alternate" hreflang="en" href="<?= e($hreflangEn) ?>">
        <link rel="alternate" hreflang="x-default" href="<?= e($hreflangEn) ?>">
    <?php endif; ?>
    <?php if ($hreflangAr !== ''): ?>
        <link rel="alternate" hreflang="ar" href="<?= e($hreflangAr) ?>">
    <?php endif; ?>

    <meta property="og:type" content="<?= e($ogType) ?>">
    <meta property="og:site_name" content="<?= e($lang->get('site_name')) ?>">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:locale" content="<?= e($locale === 'ar' ? 'ar_EG' : 'en_GB') ?>">
    <?php if ($description !== ''): ?>
        <meta property="og:description" content="<?= e($description) ?>">
    <?php endif; ?>
    <?php if ($canonical !== ''): ?>
        <meta property="og:url" content="<?= e($canonical) ?>">
    <?php endif; ?>
    <?php if ($ogImage !== ''): ?>
        <meta property="og:image" content="<?= e($ogImage) ?>">
    <?php endif; ?>

    <link rel="icon" type="image/png" sizes="32x32" href="<?= e($url->asset('img/favicon-32.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e($url->asset('img/favicon-180.png')) ?>">

    <?php foreach ($preloadFonts as $fontFile): ?>
        <link rel="preload" href="<?= e($url->asset($fontFile)) ?>" as="font" type="font/woff2" crossorigin>
    <?php endforeach; ?>

    <link rel="stylesheet" href="<?= e($url->asset('css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e($url->asset('css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e($url->asset('css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e($url->asset('css/pages.css')) ?>">
    <?php foreach (($extraCss ?? []) as $cssFile): ?>
        <link rel="stylesheet" href="<?= e($url->asset($cssFile)) ?>">
    <?php endforeach; ?>

    <?php if ($jsonLd !== null): ?>
        <script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <?php endif; ?>

    <script type="module" src="<?= e($url->asset('js/app.js')) ?>"></script>
    <?php if (!empty($loadFilterJs)): ?>
        <script type="module" src="<?= e($url->asset('js/trips-filter.js')) ?>"></script>
    <?php endif; ?>
    <?php if (!empty($loadGalleryJs)): ?>
        <script type="module" src="<?= e($url->asset('js/gallery.js')) ?>"></script>
    <?php endif; ?>
    <?php if (!empty($loadBookingJs)): ?>
        <script type="module" src="<?= e($url->asset('js/booking.js')) ?>"></script>
    <?php endif; ?>
    <?php foreach (($extraJs ?? []) as $jsFile): ?>
        <script type="module" src="<?= e($url->asset($jsFile)) ?>"></script>
    <?php endforeach; ?>
</head>
