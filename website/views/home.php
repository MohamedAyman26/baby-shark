<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var string $heroPhoto */
/** @var list<array{slug: string, name: string}> $categories */
/** @var list<array<string, mixed>> $featuredTrips */
/** @var array{vip_count: int, super_vip_count: int, vip: list<array<string, mixed>>, super_vip: list<array<string, mixed>>} $tierShowcase */
/** @var list<array{key: string, photo: string, alt: string, title: string, subtitle: string, href: string}> $destinations */
/** @var list<array{author_name: string, author_country: string, content: string, rating: ?int, trip_name: string, trip_slug: string}> $testimonials */
/** @var list<array{file_path: string, caption: string, trip_name: string, trip_slug: string}> $customerPhotos */
/** @var string $todayIso */
/** @var array<string, mixed> $siteSettings */

$locale = $lang->locale();
$tripsUrl = $url->localized('trips', $locale);
$whatsappHref = is_string($siteSettings['whatsapp_href'] ?? null) ? $siteSettings['whatsapp_href'] : '';

ob_start();
?>
<section class="hero">
    <div class="hero__media">
        <?= $view->render('partials/photo', [
            'path' => $heroPhoto,
            'alt' => $lang->get('hero_photo_alt'),
            'sizes' => '100vw',
            'class' => 'hero__img',
            'eager' => true,
            'width' => 1600,
            'height' => 1067,
        ]) ?>
    </div>
    <div class="hero__scrim" aria-hidden="true"></div>

    <div class="container hero__content">
        <div class="hero__copy">
            <h1 class="hero__title"><?= e($siteSettings['hero_title'] !== '' ? $siteSettings['hero_title'] : $lang->get('hero_title')) ?></h1>
            <p class="hero__subtitle"><?= e($siteSettings['hero_text'] !== '' ? $siteSettings['hero_text'] : $lang->get('hero_subtitle')) ?></p>
            <div class="hero__actions">
                <a class="btn btn--book" href="<?= e($tripsUrl) ?>">
                    <span><?= e($lang->get('hero_book_cta')) ?></span>
                    <?= $view->render('partials/icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm icon--dir']) ?>
                </a>
                <a class="btn btn--outline-light" href="<?= e($featuredTrips !== [] ? '#featured-trips' : $tripsUrl) ?>">
                    <?= e($lang->get('hero_explore_cta')) ?>
                </a>
            </div>
        </div>
    </div>
</section>

<div class="container quick-search-wrap">
    <form class="quick-search" method="get" action="<?= e($tripsUrl) ?>" aria-label="<?= e($lang->get('quick_search_label')) ?>">
        <div class="field">
            <label class="field__label" for="qs-category"><?= e($lang->get('quick_search_type')) ?></label>
            <select class="field__control" id="qs-category" name="category">
                <option value=""><?= e($lang->get('quick_search_all_types')) ?></option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat['slug']) ?>"><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label class="field__label" for="qs-date"><?= e($lang->get('quick_search_date')) ?></label>
            <input class="field__control" type="date" id="qs-date" name="date" min="<?= e($todayIso) ?>">
        </div>

        <div class="field">
            <label class="field__label" for="qs-people"><?= e($lang->get('quick_search_people')) ?></label>
            <input class="field__control" type="number" id="qs-people" name="people" min="1" max="50" value="2">
        </div>

        <button type="submit" class="btn btn--secondary">
            <?= $view->render('partials/icon', ['name' => 'search', 'class' => 'icon icon--sm']) ?>
            <span><?= e($lang->get('quick_search_submit')) ?></span>
        </button>
    </form>
</div>

<?php if ($featuredTrips !== []): ?>
    <?php
    $leadTrip = $featuredTrips[0];
    $restTrips = array_slice($featuredTrips, 1);
    ?>
    <section class="section" id="featured-trips">
        <div class="container">
            <?= $view->render('partials/section-heading', [
                'eyebrow' => $lang->get('home_featured_eyebrow'),
                'heading' => $lang->get('home_featured_heading'),
                'lead' => $lang->get('home_featured_lead'),
                'actionLabel' => $lang->get('home_view_all_trips'),
                'actionHref' => $tripsUrl,
            ]) ?>

            <div class="featured-layout">
                <div class="featured-lead">
                    <?= $view->render('partials/trip-card', ['trip' => $leadTrip]) ?>
                </div>
                <?php if ($restTrips !== []): ?>
                    <div class="featured-list">
                        <?php foreach ($restTrips as $trip): ?>
                            <?= $view->render('partials/trip-card', ['trip' => $trip, 'variant' => 'row']) ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($tierShowcase['vip'] !== [] || $tierShowcase['super_vip'] !== []): ?>
    <section class="section section--sand">
        <div class="container">
            <?= $view->render('partials/section-heading', [
                'eyebrow' => $lang->get('home_tiers_eyebrow'),
                'heading' => $lang->get('home_tiers_heading'),
                'lead' => $lang->get('home_tiers_lead'),
            ]) ?>

            <div class="tier-columns">
                <?php if ($tierShowcase['vip'] !== []): ?>
                    <div class="tier-col">
                        <div class="tier-col__head">
                            <h3><?= e($lang->get('home_tier_vip_title')) ?></h3>
                            <span class="muted"><?= e($lang->get('home_tier_vip_meta', ['count' => $tierShowcase['vip_count']])) ?></span>
                        </div>
                        <ul class="tier-col__list">
                            <?php foreach ($tierShowcase['vip'] as $item): ?>
                                <li class="tier-col__row">
                                    <a class="tier-col__trip-link" href="<?= e($url->localized('trips/' . $item['slug'], $locale)) ?>">
                                        <?= e($item['name']) ?>
                                    </a>
                                    <div class="tier-col__price">
                                        <?= $view->render('partials/price-label', [
                                            'priceStatus' => 'ready',
                                            'fromPrices' => $item['from_prices'],
                                        ]) ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <a class="btn btn--secondary tier-col__cta" href="<?= e($tripsUrl . '?tier=vip') ?>">
                            <span><?= e($lang->get('home_tier_vip_cta')) ?></span>
                            <?= $view->render('partials/icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm icon--dir']) ?>
                        </a>
                    </div>
                <?php endif; ?>

                <?php if ($tierShowcase['super_vip'] !== []): ?>
                    <div class="tier-col tier-col--super">
                        <div class="tier-col__head">
                            <h3><?= e($lang->get('home_tier_super_vip_title')) ?></h3>
                            <span class="muted"><?= e($lang->get('home_tier_super_vip_meta', ['count' => $tierShowcase['super_vip_count']])) ?></span>
                        </div>
                        <ul class="tier-col__list">
                            <?php foreach ($tierShowcase['super_vip'] as $item): ?>
                                <li class="tier-col__row">
                                    <a class="tier-col__trip-link" href="<?= e($url->localized('trips/' . $item['slug'], $locale)) ?>">
                                        <?= e($item['name']) ?>
                                    </a>
                                    <div class="tier-col__price">
                                        <?= $view->render('partials/price-label', [
                                            'priceStatus' => 'ready',
                                            'fromPrices' => $item['from_prices'],
                                        ]) ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <a class="btn btn--secondary tier-col__cta" href="<?= e($tripsUrl . '?tier=super_vip') ?>">
                            <span><?= e($lang->get('home_tier_super_vip_cta')) ?></span>
                            <?= $view->render('partials/icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm icon--dir']) ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="section">
    <div class="container">
        <?= $view->render('partials/section-heading', [
            'eyebrow' => $lang->get('home_destinations_eyebrow'),
            'heading' => $lang->get('home_destinations_heading'),
            'lead' => $lang->get('home_destinations_lead'),
        ]) ?>

        <div class="destinations-mosaic">
            <?php foreach ($destinations as $dest): ?>
                <a class="dest-tile dest-tile--<?= e($dest['key']) ?>" href="<?= e($dest['href']) ?>">
                    <?= $view->render('partials/photo', [
                        'path' => $dest['photo'],
                        'alt' => $dest['alt'],
                        'sizes' => '(min-width: 1024px) 40vw, (min-width: 640px) 50vw, 100vw',
                        'width' => 960,
                        'height' => 640,
                    ]) ?>
                    <span class="dest-tile__scrim" aria-hidden="true"></span>
                    <div class="dest-tile__caption">
                        <span class="dest-tile__title"><?= e($dest['title']) ?></span>
                        <span class="dest-tile__sub"><?= e($dest['subtitle']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section--sand">
    <div class="container">
        <?= $view->render('partials/section-heading', [
            'eyebrow' => $lang->get('home_why_eyebrow'),
            'heading' => $lang->get('home_why_heading'),
        ]) ?>

        <div class="facts-grid">
            <div class="fact-item">
                <span class="fact-item__icon"><?= $view->render('partials/icon', ['name' => 'tag', 'class' => 'icon icon--lg']) ?></span>
                <h3 class="fact-item__title"><?= e($lang->get('home_why_1_title')) ?></h3>
                <p class="fact-item__text"><?= e($lang->get('home_why_1_text')) ?></p>
            </div>
            <div class="fact-item">
                <span class="fact-item__icon"><?= $view->render('partials/icon', ['name' => 'users', 'class' => 'icon icon--lg']) ?></span>
                <h3 class="fact-item__title"><?= e($lang->get('home_why_2_title')) ?></h3>
                <p class="fact-item__text"><?= e($lang->get('home_why_2_text')) ?></p>
            </div>
            <div class="fact-item">
                <span class="fact-item__icon"><?= $view->render('partials/icon', ['name' => 'shield', 'class' => 'icon icon--lg']) ?></span>
                <h3 class="fact-item__title"><?= e($lang->get('home_why_3_title')) ?></h3>
                <p class="fact-item__text"><?= e($lang->get('home_why_3_text')) ?></p>
            </div>
            <div class="fact-item">
                <span class="fact-item__icon"><?= $view->render('partials/icon', ['name' => 'message', 'class' => 'icon icon--lg']) ?></span>
                <h3 class="fact-item__title"><?= e($lang->get('home_why_4_title')) ?></h3>
                <p class="fact-item__text"><?= e($lang->get('home_why_4_text')) ?></p>
            </div>
        </div>
    </div>
</section>

<?php if ($testimonials !== []): ?>
    <section class="section">
        <div class="container">
            <?= $view->render('partials/section-heading', [
                'eyebrow' => $lang->get('home_testimonials_eyebrow'),
                'heading' => $lang->get('home_testimonials_heading'),
            ]) ?>

            <div class="testimonials-list">
                <?php foreach ($testimonials as $tm): ?>
                    <blockquote class="testimonial">
                        <p class="testimonial__quote"><?= e($tm['content']) ?></p>
                        <footer class="testimonial__meta">
                            <strong><?= e($tm['author_name']) ?></strong>
                            <?php if ($tm['author_country'] !== ''): ?>
                                — <?= e($tm['author_country']) ?>
                            <?php endif; ?>
                            <?php if ($tm['trip_name'] !== '' && $tm['trip_slug'] !== ''): ?>
                                · <a href="<?= e($url->localized('trips/' . $tm['trip_slug'], $locale)) ?>"><?= e($tm['trip_name']) ?></a>
                            <?php endif; ?>
                        </footer>
                    </blockquote>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($customerPhotos !== []): ?>
    <section class="section">
        <div class="container">
            <?= $view->render('partials/section-heading', [
                'eyebrow' => $lang->get('home_photos_eyebrow'),
                'heading' => $lang->get('home_photos_heading'),
            ]) ?>

            <div class="guest-photos-grid">
                <?php foreach ($customerPhotos as $photo): ?>
                    <figure class="guest-photo">
                        <div class="photo-frame">
                            <?= $view->render('partials/photo', [
                                'path' => $photo['file_path'],
                                'alt' => $photo['caption'] !== '' ? $photo['caption'] : $photo['trip_name'],
                                'sizes' => '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw',
                                'width' => 960,
                                'height' => 640,
                            ]) ?>
                        </div>
                        <?php if ($photo['caption'] !== ''): ?>
                            <figcaption class="guest-photo__caption"><?= e($photo['caption']) ?></figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?= $view->render('partials/cta-band', [
    'heading' => $lang->get('home_cta_heading'),
    'text' => $lang->get('home_cta_text'),
    'actionLabel' => $lang->get('home_cta_browse'),
    'actionHref' => $tripsUrl,
    'siteSettings' => $siteSettings,
]) ?>
<?php
$content = (string) ob_get_clean();
echo $view->render('layouts/main', [
    'content' => $content,
    'seo' => $seo,
    'siteSettings' => $siteSettings,
]);
