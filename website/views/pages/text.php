<?php

declare(strict_types=1);

use App\Services\PlainText;

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var string $title */
/** @var string $lead */
/** @var array{slug: string, title: string, content: string, description: string} $page */
/** @var array<string, mixed> $siteSettings */
/** @var array<string, mixed> $seo */

$locale = $lang->locale();
// The rule shown before every booking comes from the settings, so both places always agree.
$cutoff = $page['slug'] === 'cancellation' ? (string) ($siteSettings['cancellation_cutoff_text'] ?? '') : '';

ob_start();
?>
<div class="container section--tight">
    <?= $view->render('partials/breadcrumb', ['items' => [
        ['label' => $lang->get('home'), 'href' => $url->localized('', $locale)],
        ['label' => $title],
    ]]) ?>
    <header class="page-header">
        <h1><?= e($title) ?></h1>
    </header>
    <div class="prose">
        <?php if ($cutoff !== ''): ?>
            <p><?= e($cutoff) ?></p>
        <?php endif; ?>
        <?= PlainText::toHtml($page['content']) ?>
    </div>
</div>
<?php
$content = (string) ob_get_clean();
echo $view->render('layouts/main', [
    'content' => $content,
    'seo' => $seo,
    'siteSettings' => $siteSettings,
]);
