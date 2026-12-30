<?php

declare(strict_types=1);

$banners = is_array($mock['active_banners'] ?? null) ? $mock['active_banners'] : [];
$filteredBanners = array_values(array_filter($banners, static function (array $banner): bool {
    $imagePath = trim((string) ($banner['image_path'] ?? ''));

    return preg_match('#^(?:/uploads/(?:e2e/)?banners/[a-f0-9]{32}\.(?:jpg|png|webp)|/assets/[A-Za-z0-9._/-]+|https://)#i', $imagePath) === 1;
}));
$hasCarousel = count($filteredBanners) > 1;
?>
<?php if ($filteredBanners !== []): ?>
    <section class="container public-banner-zone<?= $hasCarousel ? ' public-banner-zone--carousel' : '' ?>"<?= $hasCarousel ? ' data-banner-carousel aria-label="Publicidad de Radio Rumbo"' : '' ?>>
        <?php if ($hasCarousel): ?><div class="splide" role="region" aria-roledescription="carrusel" aria-label="Publicidad de Radio Rumbo"><div class="splide__track"><ul class="splide__list"><?php endif; ?>
        <?php foreach ($filteredBanners as $banner): ?>
            <?php
            $imagePath = trim((string) ($banner['image_path'] ?? ''));
            $linkUrl = trim((string) ($banner['link_url'] ?? ''));
            $imageAlt = trim((string) ($banner['subtitle'] ?? '')) ?: trim((string) ($banner['title'] ?? 'Publicidad de Radio Rumbo'));
            ?>
            <?php if ($hasCarousel): ?><li class="splide__slide"><?php endif; ?>
            <article class="public-banner-card">
                <?php if ($linkUrl !== ''): ?><a class="public-banner-link" href="<?= $e($linkUrl) ?>" target="_blank" rel="noopener noreferrer"><img src="<?= $e($imagePath) ?>" width="1520" height="400" alt="<?= $e($imageAlt) ?>" loading="lazy" decoding="async"></a><?php else: ?><img src="<?= $e($imagePath) ?>" width="1520" height="400" alt="<?= $e($imageAlt) ?>" loading="lazy" decoding="async"><?php endif; ?>
            </article>
            <?php if ($hasCarousel): ?></li><?php endif; ?>
        <?php endforeach; ?>
        <?php if ($hasCarousel): ?></ul></div></div><?php endif; ?>
    </section>
<?php endif; ?>
