<?php

declare(strict_types=1);

/** @var \App\Services\ImageUrl $imageUrl */
/** @var string $path */
/** @var string $alt */
/** @var string|null $sizes */
/** @var string|null $class */
/** @var bool|null $eager */
/** @var int|null $width */
/** @var int|null $height */

$src = $imageUrl->resolve($path, !empty($eager) ? 1600 : 960);
$srcset = $imageUrl->srcset($path);
$imgSizes = $sizes ?? '(min-width: 1024px) 50vw, 100vw';
$imgWidth = $width ?? 960;
$imgHeight = $height ?? 640;
$imgClass = $class ?? '';
$isEager = !empty($eager);
?><picture>
    <source type="image/webp" srcset="<?= e($srcset) ?>" sizes="<?= e($imgSizes) ?>">
    <img
        src="<?= e($src) ?>"
        alt="<?= e($alt) ?>"
        width="<?= e($imgWidth) ?>"
        height="<?= e($imgHeight) ?>"
        <?= $imgClass !== '' ? 'class="' . e($imgClass) . '"' : '' ?>
        <?php if ($isEager): ?>
            fetchpriority="high"
            decoding="sync"
        <?php else: ?>
            loading="lazy"
            decoding="async"
        <?php endif; ?>
    >
</picture>
