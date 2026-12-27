<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var \App\Core\Url $url */
/** @var string $title */
/** @var string $lead */
/** @var list<string> $services */
/** @var list<array<string, mixed>> $hotels */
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
    <ul class="service-list">
        <?php foreach ($services as $service): ?>
            <li class="service-list__item">
                <div class="stack-sm">
                    <h2 class="service-list__title"><?= e($lang->get('service_' . $service . '_title')) ?></h2>
                    <p class="muted"><?= e($lang->get('service_' . $service . '_lead')) ?></p>
                </div>
                <a class="btn btn--book" href="<?= e($url->localized('transfers-hotels/' . $service, $locale)) ?>" aria-label="<?= e($lang->get('request_quote_cta') . ': ' . $lang->get('service_' . $service . '_title')) ?>"><?= e($lang->get('request_quote_cta')) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php if ($hotels !== []): ?>
    <section class="section section--sand">
        <div class="container">
            <?= $view->render('partials/section-heading', [
                'heading' => $lang->get('hotels_heading'),
                'lead' => $lang->get('hotels_note'),
            ]) ?>
            <div class="hotel-list">
                <?php foreach ($hotels as $hotel): ?>
                    <article class="hotel-item">
                        <div class="photo-frame">
                            <?php if ((string) $hotel['image_path'] !== ''): ?>
                                <?= $view->render('partials/photo', [
                                    'path' => (string) $hotel['image_path'],
                                    'alt' => (string) $hotel['name'],
                                    'sizes' => '(min-width: 768px) 20rem, 100vw',
                                ]) ?>
                            <?php else: ?>
                                <?= $view->render('partials/photo-placeholder', ['label' => $lang->get('photo_placeholder_label')]) ?>
                            <?php endif; ?>
                        </div>
                        <div class="hotel-item__body">
                            <h3><?= e($hotel['name']) ?></h3>
                            <?php if ((string) $hotel['area'] !== ''): ?>
                                <p class="muted"><?= e($hotel['area']) ?></p>
                            <?php endif; ?>
                            <?php if ((string) $hotel['description'] !== ''): ?>
                                <p><?= nl2br(e($hotel['description'])) ?></p>
                            <?php endif; ?>
                            <?php if ($hotel['rooms'] !== []): ?>
                                <ul class="hotel-item__rooms">
                                    <?php foreach ($hotel['rooms'] as $room): ?>
                                        <li>
                                            <strong><?= e($room['name']) ?></strong>
                                            <span class="muted"><?= e($lang->get('hotel_room_guests', ['count' => $room['max_guests']])) ?></span>
                                            <?php if ((string) $room['description'] !== ''): ?>
                                                <p><?= nl2br(e($room['description'])) ?></p>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <a class="btn btn--outline" href="<?= e($url->localized('transfers-hotels/hotel', $locale)) ?>?hotel=<?= e(rawurlencode((string) $hotel['slug'])) ?>"><?= e($lang->get('hotel_ask_price')) ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
<?php
$content = (string) ob_get_clean();
echo $view->render('layouts/main', [
    'content' => $content,
    'seo' => $seo,
    'siteSettings' => $siteSettings,
]);
