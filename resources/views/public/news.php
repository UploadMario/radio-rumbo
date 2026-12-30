<?php

declare(strict_types=1);

$message = is_string($newsLoadMessage ?? null) ? $newsLoadMessage : null;
$facebookUrl = is_string($station['facebook_page_url'] ?? null) ? $station['facebook_page_url'] : '';
?>
<section class="section-light news-page">
    <div class="container page-title">
        <h1>Noticias</h1>
        <p>Noticias publicadas por el equipo de Radio Rumbo, con Facebook oficial como canal complementario.</p>
    </div>

    <?php if ($message !== null): ?>
        <div class="container empty-state"><?= $e($message) ?></div>
    <?php endif; ?>

    <?php if (is_array($newsItems ?? null) && $newsItems !== []): ?>
        <div class="container editorial-news-grid" aria-label="Vista previa editorial local">
            <?php foreach ($newsItems as $item): ?>
                <article class="news-card">
                    <?php if ((string) ($item['image_path'] ?? '') !== ''): ?><img src="/noticias/media/?id=<?= (int) $item['id'] ?>" alt="<?= $e((string) ($item['image_alt'] ?? $item['title'] ?? '')) ?>" width="640" height="360" loading="lazy" decoding="async"><?php endif; ?>
                    <div class="news-card__meta">
                        <span><?= $e((string) ($item['category'] ?? 'Actualidad')) ?></span>
                        <?php if ((string) ($item['published_at'] ?? '') !== ''): ?>
                            <time datetime="<?= $e((string) $item['published_at']) ?>"><?= $e(substr((string) $item['published_at'], 0, 10)) ?></time>
                        <?php endif; ?>
                    </div>
                    <h2><?= $e((string) ($item['title'] ?? 'Noticia')) ?></h2>
                    <p><?= $e((string) ($item['summary'] ?? '')) ?></p>
                    <a class="btn btn-soft" href="/noticias/<?= $e((string) ($item['slug'] ?? '')) ?>/">Leer noticia</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="container">
        <?php
        $facebookPageUrl = $facebookUrl;
        $facebookPluginUrl = is_string($station['facebook_page_plugin_url'] ?? null)
            ? $station['facebook_page_plugin_url']
            : '';
        $facebookTitle = 'Publicaciones recientes';
        $facebookDescription = 'Noticias locales, regionales y nacionales publicadas por Radio Rumbo.';
        $facebookContext = 'noticias';
        require dirname(__DIR__) . '/partials/facebook-feed.php';
        ?>
    </div>

</section>
