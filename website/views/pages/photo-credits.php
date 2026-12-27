<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var list<array{description: string, by: string, license: string, source: string}> $credits */
/** @var array<string, mixed> $siteSettings */

$locale = $lang->locale();

$breadcrumbs = [
    ['label' => $lang->get('home'), 'href' => $url->localized('', $locale)],
    ['label' => $lang->get('photo_credits_title')],
];

ob_start();
?>
<div class="container section--tight">
    <?= $view->render('partials/breadcrumb', ['items' => $breadcrumbs]) ?>

    <header class="page-header">
        <h1><?= e($lang->get('photo_credits_title')) ?></h1>
        <p class="page-header__lead"><?= e($lang->get('photo_credits_lead')) ?></p>
    </header>

    <div class="table-wrap credits-table">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col"><?= e($lang->get('photo_credits_col_photo')) ?></th>
                    <th scope="col"><?= e($lang->get('photo_credits_col_author')) ?></th>
                    <th scope="col"><?= e($lang->get('photo_credits_col_license')) ?></th>
                    <th scope="col"><?= e($lang->get('photo_credits_col_source')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($credits as $item): ?>
                    <tr>
                        <td><?= e($item['description']) ?></td>
                        <td><?= e($item['by']) ?></td>
                        <td><?= e($item['license']) ?></td>
                        <td>
                            <?php if ($item['source'] !== ''): ?>
                                <a href="<?= e($item['source']) ?>" target="_blank" rel="noopener noreferrer">
                                    <?= e($lang->get('photo_credits_view_source')) ?>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$content = (string) ob_get_clean();
echo $view->render('layouts/main', [
    'content' => $content,
    'seo' => $seo,
    'siteSettings' => $siteSettings,
]);
