<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var \App\Core\Request $request */

$locale = $lang->locale();
$alternateLocale = $lang->alternateLocale();
$currentPath = $request->path();
$switchUrl = $url->switchLocale($currentPath, $alternateLocale);
$query = $request->queryAll();
if ($query !== []) {
    $safeQuery = [];
    foreach ($query as $k => $v) {
        if (is_string($k) && is_scalar($v)) {
            $safeQuery[$k] = (string) $v;
        }
    }
    if ($safeQuery !== []) {
        $switchUrl .= '?' . http_build_query($safeQuery);
    }
}

$navItems = [
    ['label' => $lang->get('nav_trips'), 'path' => 'trips', 'match' => '#^/(en|ar)/(trips|category)(/|$)#'],
    ['label' => $lang->get('nav_transfers_hotels'), 'path' => 'transfers-hotels', 'match' => '#^/(en|ar)/transfers-hotels(/|$)#'],
    ['label' => $lang->get('nav_hurghada'), 'path' => 'hurghada', 'match' => '#^/(en|ar)/hurghada(/|$)#'],
    ['label' => $lang->get('nav_about'), 'path' => 'about', 'match' => '#^/(en|ar)/about(/|$)#'],
    ['label' => $lang->get('nav_contact'), 'path' => 'contact', 'match' => '#^/(en|ar)/contact(/|$)#'],
    ['label' => $lang->get('nav_my_bookings'), 'path' => 'my-bookings', 'match' => '#^/(en|ar)/my-bookings(/|$)#'],
];

$logo160 = $url->asset('img/logo-160.webp');
$logo320 = $url->asset('img/logo-320.webp');
$bookHref = $url->localized('trips', $locale);
?>
<header class="site-header">
    <div class="container site-header__inner">
        <a class="site-header__brand" href="<?= e($url->localized('', $locale)) ?>" aria-label="<?= e($lang->get('site_name')) ?>">
            <img
                class="site-header__logo"
                src="<?= e($logo160) ?>"
                srcset="<?= e($logo160) ?> 160w, <?= e($logo320) ?> 320w"
                sizes="(min-width: 1024px) 107px, 83px"
                width="1228"
                height="829"
                alt="<?= e($lang->get('site_name')) ?>"
                decoding="async"
            >
        </a>

        <nav class="site-header__nav" aria-label="<?= e($lang->get('main_navigation')) ?>">
            <?php foreach ($navItems as $item): ?>
                <?php $isActive = preg_match($item['match'], $currentPath) === 1; ?>
                <a
                    class="site-header__link"
                    href="<?= e($url->localized($item['path'], $locale)) ?>"
                    <?= $isActive ? 'aria-current="page"' : '' ?>
                ><?= e($item['label']) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="site-header__actions">
            <a
                class="site-header__lang"
                href="<?= e($switchUrl) ?>"
                hreflang="<?= e($alternateLocale) ?>"
                lang="<?= e($alternateLocale) ?>"
                aria-label="<?= e($lang->get('switch_language_label')) ?>"
            >
                <?= $view->render('partials/icon', ['name' => 'globe', 'class' => 'icon icon--sm']) ?>
                <span><?= e($lang->get('switch_language')) ?></span>
            </a>

            <a class="btn btn--book site-header__book-desktop" href="<?= e($bookHref) ?>">
                <?= e($lang->get('nav_book')) ?>
            </a>

            <button
                type="button"
                class="site-header__menu-btn"
                aria-expanded="false"
                aria-controls="mobile-menu-drawer"
                aria-label="<?= e($lang->get('menu_open')) ?>"
                data-menu-open
            >
                <?= $view->render('partials/icon', ['name' => 'menu', 'class' => 'icon icon--lg']) ?>
            </button>
        </div>
    </div>
</header>

<div
    class="drawer"
    id="mobile-menu-drawer"
    role="dialog"
    aria-modal="true"
    aria-label="<?= e($lang->get('mobile_navigation')) ?>"
    hidden
    data-menu-drawer
>
    <div class="drawer__backdrop" data-menu-close></div>
    <div class="drawer__panel">
        <div class="drawer__head">
            <span class="drawer__title"><?= e($lang->get('site_name')) ?></span>
            <button
                type="button"
                class="drawer__close"
                aria-label="<?= e($lang->get('menu_close')) ?>"
                data-menu-close
            >
                <?= $view->render('partials/icon', ['name' => 'x', 'class' => 'icon icon--md']) ?>
            </button>
        </div>

        <nav aria-label="<?= e($lang->get('mobile_navigation')) ?>">
            <ul class="drawer__list">
                <?php foreach ($navItems as $item): ?>
                    <li class="drawer__item">
                        <a class="drawer__link" href="<?= e($url->localized($item['path'], $locale)) ?>">
                            <span><?= e($item['label']) ?></span>
                            <?= $view->render('partials/icon', ['name' => 'chevron-right', 'class' => 'icon icon--sm icon--dir']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="drawer__footer">
            <a class="btn btn--book btn--full" href="<?= e($bookHref) ?>">
                <?= e($lang->get('nav_book')) ?>
            </a>
            <a class="btn btn--outline btn--full" href="<?= e($switchUrl) ?>" hreflang="<?= e($alternateLocale) ?>" lang="<?= e($alternateLocale) ?>">
                <?= $view->render('partials/icon', ['name' => 'globe', 'class' => 'icon icon--sm']) ?>
                <span><?= e($lang->get('switch_language')) ?></span>
            </a>
        </div>
    </div>
</div>
