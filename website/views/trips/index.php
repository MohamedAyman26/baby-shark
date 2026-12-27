<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var string $pageHeading */
/** @var string $pageLead */
/** @var array{slug: string, name: string}|null $activeCategory */
/** @var list<array{slug: string, name: string, trip_count: int}> $categories */
/** @var list<string> $tiers */
/** @var list<string> $currencies */
/** @var array{items: list<array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int, filters: array<string, string>} $listing */
/** @var array<string, string> $filters */
/** @var list<array{label: string, remove_url: string}> $appliedChips */
/** @var string $basePath */
/** @var string $formAction */
/** @var string $clearAllUrl */
/** @var string $todayIso */
/** @var array<string, mixed> $siteSettings */

$locale = $lang->locale();
$total = $listing['total'];
$countText = $total === 1
    ? $lang->get('results_count_one', ['count' => $total])
    : $lang->get('results_count_other', ['count' => $total]);

$breadcrumbs = [
    ['label' => $lang->get('home'), 'href' => $url->localized('', $locale)],
    ['label' => $lang->get('trips_heading'), 'href' => $url->localized('trips', $locale)],
];
if ($activeCategory !== null) {
    $breadcrumbs[] = ['label' => $activeCategory['name']];
}

$paginationParams = [];
foreach ($filters as $k => $v) {
    if ($v !== '' && !($k === 'sort' && $v === 'recommended') && !($activeCategory !== null && $k === 'category')) {
        $paginationParams[$k] = $v;
    }
}

ob_start();
?>
<div class="container section--tight">
    <?= $view->render('partials/breadcrumb', ['items' => $breadcrumbs]) ?>

    <header class="page-header">
        <h1><?= e($pageHeading) ?></h1>
        <p class="page-header__lead"><?= e($pageLead) ?></p>
    </header>

    <div class="listing-layout">
        <aside class="filter-sidebar" aria-label="<?= e($lang->get('filters_heading')) ?>">
            <?= $view->render('partials/trip-filter-form', [
                'formAction' => $formAction,
                'clearAllUrl' => $clearAllUrl,
                'idPrefix' => 'desk',
                'filters' => $filters,
                'categories' => $categories,
                'activeCategory' => $activeCategory,
                'tiers' => $tiers,
                'currencies' => $currencies,
                'todayIso' => $todayIso,
                'autoSubmit' => true,
            ]) ?>
        </aside>

        <div>
            <div class="listing-toolbar">
                <p class="listing-toolbar__count"><?= e($countText) ?></p>
                <button
                    type="button"
                    class="btn btn--outline listing-toolbar__mobile-btn"
                    aria-expanded="false"
                    aria-controls="mobile-filter-dialog"
                    data-filter-open
                >
                    <?= $view->render('partials/icon', ['name' => 'filter', 'class' => 'icon icon--sm']) ?>
                    <span><?= e($lang->get('filters_open_mobile')) ?></span>
                </button>
            </div>

            <?php if ($appliedChips !== []): ?>
                <div class="chip-list listing-chips">
                    <?php foreach ($appliedChips as $chip): ?>
                        <a class="chip" href="<?= e($chip['remove_url']) ?>" aria-label="<?= e($lang->get('remove_filter') . ': ' . $chip['label']) ?>">
                            <span><?= e($chip['label']) ?></span>
                            <?= $view->render('partials/icon', ['name' => 'x', 'class' => 'icon icon--sm']) ?>
                        </a>
                    <?php endforeach; ?>
                    <a class="btn btn--quiet" href="<?= e($clearAllUrl) ?>"><?= e($lang->get('filters_clear_all')) ?></a>
                </div>
            <?php endif; ?>

            <?php if ($listing['items'] === []): ?>
                <?= $view->render('partials/empty-state', [
                    'title' => $lang->get('empty_trips_title'),
                    'text' => $lang->get('empty_trips_text'),
                    'actionLabel' => $lang->get('filters_clear_all'),
                    'actionHref' => $clearAllUrl,
                ]) ?>
            <?php else: ?>
                <h2 class="sr-only"><?= e($lang->get('nav_trips')) ?></h2>
                <div class="trips-grid">
                    <?php foreach ($listing['items'] as $index => $trip): ?>
                        <?= $view->render('partials/trip-card', ['trip' => $trip, 'eager' => $index === 0]) ?>
                    <?php endforeach; ?>
                </div>

                <?= $view->render('partials/pagination', [
                    'page' => $listing['page'],
                    'totalPages' => $listing['total_pages'],
                    'basePath' => $basePath,
                    'queryParams' => $paginationParams,
                ]) ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div
    class="filter-dialog"
    id="mobile-filter-dialog"
    role="dialog"
    aria-modal="true"
    aria-label="<?= e($lang->get('filters_heading')) ?>"
    hidden
    data-filter-dialog
>
    <div class="drawer__backdrop" data-filter-close></div>
    <div class="filter-dialog__panel">
        <div class="drawer__head">
            <h2 class="drawer__title"><?= e($lang->get('filters_heading')) ?></h2>
            <button type="button" class="drawer__close" aria-label="<?= e($lang->get('close')) ?>" data-filter-close>
                <?= $view->render('partials/icon', ['name' => 'x', 'class' => 'icon icon--md']) ?>
            </button>
        </div>
        <div class="stack-md">
            <?= $view->render('partials/trip-filter-form', [
                'formAction' => $formAction,
                'clearAllUrl' => $clearAllUrl,
                'idPrefix' => 'mob',
                'filters' => $filters,
                'categories' => $categories,
                'activeCategory' => $activeCategory,
                'tiers' => $tiers,
                'currencies' => $currencies,
                'todayIso' => $todayIso,
                'autoSubmit' => false,
            ]) ?>
        </div>
    </div>
</div>
<?php
$content = (string) ob_get_clean();
echo $view->render('layouts/main', [
    'content' => $content,
    'seo' => $seo,
    'siteSettings' => $siteSettings,
    'loadFilterJs' => true,
]);
