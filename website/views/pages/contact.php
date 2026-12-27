<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var string $title */
/** @var string $lead */
/** @var array<string, mixed> $siteSettings */
/** @var array<string, mixed> $seo */

$locale = $lang->locale();

// Only what the company has filled in is shown.
$rows = [];
if (($siteSettings['whatsapp_href'] ?? null) !== null) {
    $rows[] = ['label' => $lang->get('booking_label_whatsapp'), 'links' => [['text' => "\u{200E}" . $siteSettings['whatsapp_number'], 'href' => $siteSettings['whatsapp_href']]]];
}
if ($siteSettings['contact_email'] !== '') {
    $rows[] = ['label' => $lang->get('contact_email'), 'links' => [['text' => $siteSettings['contact_email'], 'href' => 'mailto:' . $siteSettings['contact_email']]]];
}
if ($siteSettings['contact_address'] !== '') {
    $rows[] = ['label' => $lang->get('contact_address'), 'links' => [['text' => $siteSettings['contact_address'], 'href' => '']]];
}
$social = [];
foreach (['social_facebook' => 'Facebook', 'social_instagram' => 'Instagram', 'social_tiktok' => 'TikTok'] as $key => $name) {
    if ((string) $siteSettings[$key] !== '') {
        $social[] = ['text' => $name, 'href' => (string) $siteSettings[$key]];
    }
}
if ($social !== []) {
    $rows[] = ['label' => $lang->get('contact_social'), 'links' => $social];
}

ob_start();
?>
<div class="container section--tight">
    <?= $view->render('partials/breadcrumb', ['items' => [
        ['label' => $lang->get('home'), 'href' => $url->localized('', $locale)],
        ['label' => $title],
    ]]) ?>
    <header class="page-header">
        <h1><?= e($title) ?></h1>
        <p class="page-header__lead"><?= e($lead) ?></p>
    </header>
    <?php if ($rows !== []): ?>
        <dl class="contact-list">
            <?php foreach ($rows as $row): ?>
                <div class="contact-list__row">
                    <dt><?= e($row['label']) ?></dt>
                    <dd>
                        <?php foreach ($row['links'] as $link): ?>
                            <?php if ($link['href'] !== ''): ?>
                                <a class="contact-list__link" href="<?= e($link['href']) ?>"<?= str_starts_with($link['href'], 'https://') ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><bdi><?= e($link['text']) ?></bdi></a>
                            <?php else: ?>
                                <?= nl2br(e($link['text'])) ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </dd>
                </div>
            <?php endforeach; ?>
        </dl>
    <?php endif; ?>
</div>
<?= $view->render('partials/cta-band', [
    'heading' => $lang->get('contact_form_heading'),
    'text' => $lang->get('contact_form_text'),
    'actionLabel' => $lang->get('quote_title'),
    'actionHref' => $url->localized('quote', $locale),
    'siteSettings' => $siteSettings,
]) ?>
<?php
$content = (string) ob_get_clean();
echo $view->render('layouts/main', [
    'content' => $content,
    'seo' => $seo,
    'siteSettings' => $siteSettings,
]);
