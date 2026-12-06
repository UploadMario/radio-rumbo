<?php

declare(strict_types=1);

$message = is_string($newsLoadMessage ?? null) ? $newsLoadMessage : null;
$facebookUrl = is_string($station['facebook_page_url'] ?? null) ? $station['facebook_page_url'] : '';
?>
<section class="section-light news-page">
    <div class="container page-title">
        <span class="section-kicker">Actualidad</span>
        <h1>Noticias</h1>
        <p>Las publicaciones recientes de Radio Rumbo se muestran directamente desde su página oficial de Facebook para mantener la información actualizada.</p>
    </div>

    <?php if ($message !== null): ?>
        <div class="container empty-state"><?= $e($message) ?></div>
    <?php endif; ?>

    <?php if (is_array($newsItems ?? null) && $newsItems !== []): ?>
        <div class="container editorial-news-grid" aria-label="Vista previa editorial local">
            <?php foreach ($newsItems as $item): ?>
                <article class="news-card">
                    <span><?= $e((string) ($item['category'] ?? 'Actualidad')) ?></span>
                    <h2><?= $e((string) ($item['title'] ?? 'Noticia')) ?></h2>
                    <p><?= $e((string) ($item['summary'] ?? '')) ?></p>
                    <?php if ((string) ($item['published_at'] ?? '') !== ''): ?>
                        <time datetime="<?= $e((string) $item['published_at']) ?>"><?= $e(substr((string) $item['published_at'], 0, 10)) ?></time>
                    <?php endif; ?>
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
