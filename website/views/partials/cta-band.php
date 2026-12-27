<?php

declare(strict_types=1);

/** @var \App\Core\View $view */
/** @var \App\Core\Lang $lang */
/** @var string $heading */
/** @var string $text */
/** @var string $actionLabel */
/** @var string $actionHref */
/** @var array<string, mixed> $siteSettings */

$whatsappHref = (string) ($siteSettings['whatsapp_href'] ?? '');
?>
<section class="section section--navy">
    <div class="container cta-band">
        <div class="cta-band__copy">
            <h2><?= e($heading) ?></h2>
            <p class="cta-band__text"><?= e($text) ?></p>
        </div>
        <div class="cta-band__actions">
            <a class="btn btn--book" href="<?= e($actionHref) ?>">
                <span><?= e($actionLabel) ?></span>
                <?= $view->render('partials/icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm icon--dir']) ?>
            </a>
            <?php if ($whatsappHref !== ''): ?>
                <a class="btn btn--whatsapp" href="<?= e($whatsappHref) ?>" target="_blank" rel="noopener noreferrer">
                    <?= $view->render('partials/icon', ['name' => 'message', 'class' => 'icon icon--sm']) ?>
                    <span><?= e($lang->get('whatsapp_cta')) ?></span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>
