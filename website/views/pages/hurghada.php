<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var string $title */
/** @var string $lead */
/** @var list<array<string, mixed>> $experiences */
/** @var array<string, mixed> $siteSettings */
/** @var array<string, mixed> $seo */

$locale = $lang->locale();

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
    <div class="experience-grid">
        <?php foreach ($experiences as $index => $item): ?>
            <a class="dest-tile" href="<?= e($url->localized($item['slug'], $locale)) ?>">
                <?php if ($item['photo'] !== null): ?>
                    <?= $view->render('partials/photo', [
                        'path' => $item['photo']['path'],
                        'alt' => '',
                        'sizes' => '(min-width: 1024px) 40vw, (min-width: 640px) 50vw, 100vw',
                        'eager' => $index === 0,
                    ]) ?>
                <?php endif; ?>
                <span class="dest-tile__scrim" aria-hidden="true"></span>
                <span class="dest-tile__caption">
                    <span class="dest-tile__title"><?= e($item['title']) ?></span>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
<?= $view->render('partials/cta-band', [
    'heading' => $lang->get('experience_cta_heading'),
    'text' => $lang->get('experience_cta_text'),
    'actionLabel' => $lang->get('request_quote_cta'),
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
