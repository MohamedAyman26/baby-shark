<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var int $page */
/** @var int $totalPages */
/** @var string $basePath localized public path; ignored when $baseUrl is given */
/** @var string|null $baseUrl */
/** @var array<string, string> $queryParams */

if ($totalPages <= 1) {
    return;
}

$locale = $lang->locale();
$baseUrl = $baseUrl ?? $url->localized($basePath, $locale);
$buildPageUrl = static function (int $targetPage) use ($baseUrl, $queryParams): string {
    $params = $queryParams;
    if ($targetPage > 1) {
        $params['page'] = (string) $targetPage;
    } else {
        unset($params['page']);
    }
    return $params === [] ? $baseUrl : ($baseUrl . '?' . http_build_query($params));
};
?>
<nav class="pagination" aria-label="<?= e($lang->get('pagination_label')) ?>">
    <p class="pagination__info">
        <?= e($lang->get('pagination_page', ['page' => $page, 'total' => $totalPages])) ?>
    </p>
    <div class="pagination__controls">
        <?php if ($page > 1): ?>
            <a class="pagination__link" href="<?= e($buildPageUrl($page - 1)) ?>" rel="prev">
                <?= $view->render('partials/icon', ['name' => 'chevron-left', 'class' => 'icon icon--sm icon--dir']) ?>
                <span><?= e($lang->get('previous')) ?></span>
            </a>
        <?php endif; ?>

        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <a
                class="pagination__link"
                href="<?= e($buildPageUrl($p)) ?>"
                <?= $p === $page ? 'aria-current="page"' : '' ?>
            ><?= e($p) ?></a>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
            <a class="pagination__link" href="<?= e($buildPageUrl($page + 1)) ?>" rel="next">
                <span><?= e($lang->get('next')) ?></span>
                <?= $view->render('partials/icon', ['name' => 'chevron-right', 'class' => 'icon icon--sm icon--dir']) ?>
            </a>
        <?php endif; ?>
    </div>
</nav>
