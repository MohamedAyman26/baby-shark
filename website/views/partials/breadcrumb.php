<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var list<array{label: string, href?: string}> $items */
?>
<nav class="breadcrumb" aria-label="<?= e($lang->get('breadcrumb_label')) ?>">
    <ol class="breadcrumb__list">
        <?php $lastIdx = count($items) - 1; ?>
        <?php foreach ($items as $idx => $item): ?>
            <li class="breadcrumb__item">
                <?php if ($idx > 0): ?>
                    <?= $view->render('partials/icon', ['name' => 'chevron-right', 'class' => 'icon icon--sm icon--dir']) ?>
                <?php endif; ?>
                <?php if ($idx < $lastIdx && !empty($item['href'])): ?>
                    <a class="breadcrumb__link" href="<?= e($item['href']) ?>"><?= e($item['label']) ?></a>
                <?php else: ?>
                    <span class="breadcrumb__current" aria-current="page"><?= e($item['label']) ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
<?php
$schemaItems = [];
foreach ($items as $idx => $item) {
    $schemaItems[] = ['@type' => 'ListItem', 'position' => $idx + 1, 'name' => $item['label']]
        + (empty($item['href']) ? [] : ['item' => $item['href']]);
}
?>
<script type="application/ld+json"><?= json_encode(
    ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $schemaItems],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
) ?></script>
