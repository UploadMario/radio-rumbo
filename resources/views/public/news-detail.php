<?php

declare(strict_types=1);

$item = is_array($newsItem ?? null) ? $newsItem : null;
$title = is_array($item) ? (string) ($item['title'] ?? 'Noticia') : 'Noticia no encontrada';
$imagePath = is_array($item) && (string) ($item['image_path'] ?? '') !== ''
    ? '/noticias/media/?id=' . (int) $item['id']
    : '';
?>
<article class="section-light news-detail">
    <div class="container page-title">
        <a class="text-link" href="/noticias/">Volver a noticias</a>
        <?php if ($item !== null): ?>
            <span class="section-kicker"><?= $e((string) ($item['category'] ?? 'Actualidad')) ?></span>
            <h1><?= $e($title) ?></h1>
            <?php if ((string) ($item['published_at'] ?? '') !== ''): ?><time datetime="<?= $e((string) $item['published_at']) ?>"><?= $e(substr((string) $item['published_at'], 0, 10)) ?></time><?php endif; ?>
        <?php else: ?>
            <h1>Noticia no encontrada</h1>
            <p>La publicación ya no está disponible.</p>
        <?php endif; ?>
    </div>
    <?php if ($item !== null): ?>
        <div class="container news-detail__body">
            <?php if ($imagePath !== ''): ?><img src="<?= $e($imagePath) ?>" alt="<?= $e((string) ($item['image_alt'] ?? $title)) ?>" width="1200" height="675" decoding="async"><?php endif; ?>
            <?php if ((string) ($item['summary'] ?? '') !== ''): ?><p class="news-detail__summary"><?= $e((string) $item['summary']) ?></p><?php endif; ?>
            <div class="news-detail__copy"><?= nl2br($e((string) ($item['body'] ?? ''))) ?></div>
        </div>
    <?php endif; ?>
</article>
