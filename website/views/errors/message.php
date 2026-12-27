<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var int $code */
/** @var string $heading */
/** @var string $text */
/** @var array<string, mixed> $siteSettings */
/** @var array<string, mixed> $seo */

ob_start();
?>
<div class="container">
    <div class="error-page">
        <p class="error-page__code"><?= e($code) ?></p>
        <h1><?= e($heading) ?></h1>
        <p class="muted"><?= e($text) ?></p>
        <a class="btn btn--secondary" href="<?= e($url->localized('trips', $lang->locale())) ?>"><?= e($lang->get('not_found_trips_cta')) ?></a>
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
