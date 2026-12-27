<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var array<string, mixed> $siteSettings */
/** @var list<array{slug: string, name: string}> $navCategories */

$locale = $lang->locale();
$logo160 = $url->asset('img/logo-160.webp');
$logo320 = $url->asset('img/logo-320.webp');

$whatsappNumber = (string) ($siteSettings['whatsapp_number'] ?? '');
$whatsappHref = is_string($siteSettings['whatsapp_href'] ?? null) ? $siteSettings['whatsapp_href'] : '';
$contactEmail = (string) ($siteSettings['contact_email'] ?? '');
$contactAddress = (string) ($siteSettings['contact_address'] ?? '');
$licenseInfo = (string) ($siteSettings['license_info'] ?? '');

$socialLinks = [];
foreach ([
    'social_facebook' => 'Facebook',
    'social_instagram' => 'Instagram',
    'social_tiktok' => 'TikTok',
] as $key => $label) {
    $href = (string) ($siteSettings[$key] ?? '');
    if ($href !== '') {
        $socialLinks[] = ['label' => $label, 'href' => $href];
    }
}

$hasContact = $whatsappHref !== '' || $contactEmail !== '' || $contactAddress !== '' || $socialLinks !== [];
?>
<footer class="site-footer">
    <div class="container">
        <div class="site-footer__grid">
            <div>
                <a class="site-footer__logo-box" href="<?= e($url->localized('', $locale)) ?>" aria-label="<?= e($lang->get('site_name')) ?>">
                    <img
                        class="site-footer__logo"
                        src="<?= e($logo160) ?>"
                        srcset="<?= e($logo160) ?> 160w, <?= e($logo320) ?> 320w"
                        sizes="83px"
                        width="1228"
                        height="829"
                        alt="<?= e($lang->get('site_name')) ?>"
                        loading="lazy"
                        decoding="async"
                    >
                </a>
                <p class="site-footer__tagline"><?= e($lang->get('footer_tagline')) ?></p>
                <p class="site-footer__tagline"><?= e($lang->get('site_location')) ?></p>
            </div>

            <div>
                <h2 class="site-footer__heading"><?= e($lang->get('footer_explore')) ?></h2>
                <ul class="site-footer__list">
                    <li><a class="site-footer__link" href="<?= e($url->localized('trips', $locale)) ?>"><?= e($lang->get('nav_trips')) ?></a></li>
                    <li><a class="site-footer__link" href="<?= e($url->localized('transfers-hotels', $locale)) ?>"><?= e($lang->get('nav_transfers_hotels')) ?></a></li>
                    <li><a class="site-footer__link" href="<?= e($url->localized('hurghada', $locale)) ?>"><?= e($lang->get('nav_hurghada')) ?></a></li>
                    <li><a class="site-footer__link" href="<?= e($url->localized('about', $locale)) ?>"><?= e($lang->get('nav_about')) ?></a></li>
                    <li><a class="site-footer__link" href="<?= e($url->localized('contact', $locale)) ?>"><?= e($lang->get('nav_contact')) ?></a></li>
                    <li><a class="site-footer__link" href="<?= e($url->localized('faq', $locale)) ?>"><?= e($lang->get('faq_title')) ?></a></li>
                    <li><a class="site-footer__link" href="<?= e($url->localized('my-bookings', $locale)) ?>"><?= e($lang->get('nav_my_bookings')) ?></a></li>
                </ul>
            </div>

            <div>
                <h2 class="site-footer__heading"><?= e($lang->get('footer_categories')) ?></h2>
                <ul class="site-footer__list">
                    <?php foreach (($navCategories ?? []) as $cat): ?>
                        <li>
                            <a class="site-footer__link" href="<?= e($url->localized('category/' . $cat['slug'], $locale)) ?>">
                                <?= e($cat['name']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <?php if ($hasContact): ?>
                <div>
                    <h2 class="site-footer__heading"><?= e($lang->get('footer_contact')) ?></h2>
                    <div class="stack-sm">
                        <?php if ($whatsappHref !== ''): ?>
                            <a class="site-footer__link" href="<?= e($whatsappHref) ?>" target="_blank" rel="noopener noreferrer">
                                <?= $view->render('partials/icon', ['name' => 'message', 'class' => 'icon icon--sm']) ?>
                                <span><?= e($lang->get('footer_whatsapp')) ?>: <bdi dir="ltr"><?= e($whatsappNumber) ?></bdi></span>
                            </a>
                        <?php endif; ?>
                        <?php if ($contactEmail !== ''): ?>
                            <a class="site-footer__link" href="mailto:<?= e($contactEmail) ?>">
                                <?= $view->render('partials/icon', ['name' => 'mail', 'class' => 'icon icon--sm']) ?>
                                <span><bdi dir="ltr"><?= e($contactEmail) ?></bdi></span>
                            </a>
                        <?php endif; ?>
                        <?php if ($contactAddress !== ''): ?>
                            <div class="site-footer__contact-row">
                                <?= $view->render('partials/icon', ['name' => 'map-pin', 'class' => 'icon icon--sm']) ?>
                                <span><?= e($contactAddress) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($socialLinks !== []): ?>
                            <ul class="site-footer__list">
                                <?php foreach ($socialLinks as $social): ?>
                                    <li>
                                        <a class="site-footer__link" href="<?= e($social['href']) ?>" target="_blank" rel="noopener noreferrer">
                                            <?= e($social['label']) ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="site-footer__bottom">
            <div>
                <p><?= e($lang->get('footer_copyright', ['year' => date('Y')])) ?></p>
                <?php if ($licenseInfo !== ''): ?>
                    <p><?= e($licenseInfo) ?></p>
                <?php endif; ?>
            </div>
            <div class="site-footer__legal">
                <a href="<?= e($url->localized('photo-credits', $locale)) ?>"><?= e($lang->get('footer_photo_credits')) ?></a>
                <a href="<?= e($url->localized('cancellation', $locale)) ?>"><?= e($lang->get('footer_cancellation')) ?></a>
                <a href="<?= e($url->localized('privacy', $locale)) ?>"><?= e($lang->get('footer_privacy')) ?></a>
                <a href="<?= e($url->localized('terms', $locale)) ?>"><?= e($lang->get('footer_terms')) ?></a>
            </div>
        </div>
    </div>
</footer>
