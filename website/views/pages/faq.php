<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var string $title */
/** @var string $lead */
/** @var list<array{question: string, answer: string}> $faqs */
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
    <div class="faq-list">
        <?php foreach ($faqs as $faq): ?>
            <details class="faq-item">
                <summary class="faq-item__question"><?= e($faq['question']) ?></summary>
                <p class="faq-item__answer"><?= nl2br(e($faq['answer'])) ?></p>
            </details>
        <?php endforeach; ?>
    </div>
</div>
<?= $view->render('partials/cta-band', [
    'heading' => $lang->get('faq_more_heading'),
    'text' => $lang->get('contact_form_text'),
    'actionLabel' => $lang->get('contact_form_heading'),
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
