<?php

declare(strict_types=1);

$bannerPosition = is_string($bannerPosition ?? null) ? $bannerPosition : 'home_middle';
$banners = is_array($mock['active_banners'] ?? null) ? $mock['active_banners'] : [];
$filteredBanners = array_values(array_filter(
    $banners,
    static fn (array $banner): bool => (string) ($banner['position'] ?? '') === $bannerPosition
));
?>
<?php if ($filteredBanners !== []): ?>
    <?php $hasCarousel = count($filteredBanners) > 1; ?>
    <section class="container public-banner-zone public-banner-<?= $e($bannerPosition) ?><?= $hasCarousel ? ' public-banner-zone--carousel' : '' ?>"<?= $hasCarousel ? ' data-banner-carousel aria-label="Publicidad de Radio Rumbo"' : '' ?>>
        <?php if ($hasCarousel): ?><div class="splide" role="region" aria-roledescription="carrusel" aria-label="Publicidad de Radio Rumbo"><div class="splide__track"><ul class="splide__list"><?php endif; ?>
        <?php foreach ($filteredBanners as $banner): ?>
            <?php $imagePath = (string) ($banner['image_path'] ?? ''); ?>
            <?php if ($hasCarousel): ?><li class="splide__slide"><?php endif; ?>
            <article class="public-banner-card">
                <?php if ($imagePath !== ''): ?>
                    <img src="<?= $e($imagePath) ?>" width="320" height="180" alt="<?= $e((string) ($banner['title'] ?? 'Publicidad de Radio Rumbo')) ?>" loading="lazy" decoding="async" fetchpriority="low">
                <?php else: ?>
                    <div class="banner-placeholder" aria-hidden="true">R</div>
                <?php endif; ?>
                <div>
                    <span class="section-kicker">Radio Rumbo</span>
                    <h2><?= $e((string) $banner['title']) ?></h2>
                    <?php if ((string) ($banner['subtitle'] ?? '') !== ''): ?>
                        <p><?= $e((string) $banner['subtitle']) ?></p>
                    <?php endif; ?>
                    <?php if ((string) ($banner['link_url'] ?? '') !== ''): ?>
                        <a class="btn btn-primary" href="<?= $e((string) $banner['link_url']) ?>" target="_blank" rel="noopener noreferrer">Ver más</a>
                    <?php endif; ?>
                </div>
            </article>
            <?php if ($hasCarousel): ?></li><?php endif; ?>
        <?php endforeach; ?>
        <?php if ($hasCarousel): ?></ul></div></div><?php endif; ?>
    </section>
<?php endif; ?>
