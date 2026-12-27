<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var array<string, mixed> $siteSettings */

$locale = $lang->locale();

ob_start();
?>
<div class="container">
    <div class="error-page">
        <p class="error-page__code">404</p>
        <h1><?= e($lang->get('not_found_title')) ?></h1>
        <p class="muted"><?= e($lang->get('not_found_message')) ?></p>
        <div class="hero__actions">
            <a class="btn btn--book" href="<?= e($url->localized('', $locale)) ?>"><?= e($lang->get('back_home')) ?></a>
            <a class="btn btn--outline" href="<?= e($url->localized('trips', $locale)) ?>"><?= e($lang->get('not_found_trips_cta')) ?></a>
        </div>
    </div>
</div>
<?php
$content = (string) ob_get_clean();
echo $view->render('layouts/main', [
    'content' => $content,
    'seo' => $seo ?? [],
    'siteSettings' => $siteSettings ?? [],
]);
