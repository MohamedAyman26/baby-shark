<?php

declare(strict_types=1);

use App\Services\PlainText;

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var string $title */
/** @var string $lead */
/** @var array{slug: string, title: string, content: string, description: string} $page */
/** @var array{path: string, alt: string}|null $photo */
/** @var array<string, mixed> $siteSettings */
/** @var array<string, mixed> $seo */

$locale = $lang->locale();

ob_start();
?>
<div class="container section--tight">
    <?= $view->render('partials/breadcrumb', ['items' => [
        ['label' => $lang->get('home'), 'href' => $url->localized('', $locale)],
        ['label' => $lang->get('nav_hurghada'), 'href' => $url->localized('hurghada', $locale)],
        ['label' => $title],
    ]]) ?>
    <div class="experience-layout">
        <div>
            <h1 class="experience-layout__title"><?= e($title) ?></h1>
            <div class="prose">
                <?= PlainText::toHtml($page['content']) ?>
            </div>
        </div>
        <?php if ($photo !== null): ?>
            <figure class="experience-layout__photo">
                <div class="photo-frame">
                    <?= $view->render('partials/photo', [
                        'path' => $photo['path'],
                        'alt' => '',
                        'sizes' => '(min-width: 1024px) 50vw, 100vw',
                        'eager' => true,
                    ]) ?>
                </div>
                <figcaption class="experience-layout__caption"><?= e($photo['alt']) ?></figcaption>
            </figure>
        <?php endif; ?>
    </div>
</div>
<?= $view->render('partials/cta-band', [
    'heading' => $lang->get('experience_cta_heading'),
    'text' => $lang->get('experience_cta_text'),
    'actionLabel' => $lang->get('request_quote_cta'),
    'actionHref' => $url->localized($page['slug'] . '/quote', $locale),
    'siteSettings' => $siteSettings,
]) ?>
<?php
$content = (string) ob_get_clean();
echo $view->render('layouts/main', [
    'content' => $content,
    'seo' => $seo,
    'siteSettings' => $siteSettings,
]);
