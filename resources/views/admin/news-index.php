<?php

declare(strict_types=1);

use App\Helpers\SecurityHelper;

$items = is_array($newsItems ?? null) ? $newsItems : [];
$flashSuccess = is_string($flashSuccess ?? null) ? $flashSuccess : null;
$error = is_string($error ?? null) ? $error : null;
$adminHeader = [
    'eyebrow' => 'Gestión editorial',
    'title' => 'Noticias',
    'description' => 'Revisa borradores y publicaciones sin perder de vista su estado editorial.',
    'actions' => [
        ['href' => '/admin/news/create/', 'label' => 'Nueva noticia', 'variant' => 'primary'],
        ['href' => '/admin/dashboard/', 'label' => 'Volver al panel'],
    ],
];
?>
<?php require dirname(__DIR__) . '/partials/admin-page-header.php'; ?>

<?php if ($flashSuccess !== null): ?><div class="admin-notice"><?= $e($flashSuccess) ?></div><?php endif; ?>
<?php if ($error !== null): ?><div class="admin-error"><?= $e($error) ?></div><?php endif; ?>

<section class="admin-panel admin-list-panel" aria-labelledby="news-list-title">
    <div class="admin-list-toolbar">
        <div><h2 id="news-list-title">Contenido editorial</h2><p>Busca por título, categoría o estado.</p></div>
        <label class="admin-search" for="news-filter">Buscar noticias<input id="news-filter" type="search" data-admin-filter aria-controls="news-table" autocomplete="off"></label>
    </div>
    <p class="admin-result-count" data-admin-count="news-table" aria-live="polite"></p>
    <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Listado de noticias">
    <table id="news-table">
        <caption class="admin-visually-hidden">Noticias administradas</caption>
        <thead><tr><th scope="col">Imagen</th><th scope="col">Título</th><th scope="col">Categoría</th><th scope="col">Estado</th><th scope="col">Publicación</th><th scope="col">Acciones</th></tr></thead>
        <tbody>
            <?php if ($items === []): ?>
                <tr><td colspan="6">No hay noticias registradas todavía.</td></tr>
            <?php endif; ?>
            <?php foreach ($items as $item): ?>
                <?php $statusLabels = ['draft' => 'Borrador', 'published' => 'Publicada', 'archived' => 'Archivada']; ?>
                <tr data-admin-row data-search-text="<?= $e((string) ($item['title'] ?? '') . ' ' . ($item['category'] ?? '') . ' ' . ($item['status'] ?? '')) ?>">
                    <td data-label="Imagen">
                        <?php $imagePath = (string) ($item['image_path'] ?? ''); ?>
                        <?php if (preg_match('#^private://news/[a-f0-9]{32}\.(?:jpg|png|webp)$#', $imagePath) === 1): ?>
                            <img class="admin-thumb admin-thumb--news" src="/admin/news/media/?id=<?= $e((string) $item['id']) ?>" alt="" width="96" height="54" loading="lazy">
                        <?php else: ?>
                            <span class="admin-media-empty">Sin imagen</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Título"><?= $e((string) $item['title']) ?></td>
                    <td data-label="Categoría"><?= $e((string) $item['category']) ?></td>
                    <td data-label="Estado"><span class="status-badge status-<?= $e((string) $item['status']) ?>"><?= $e($statusLabels[(string) $item['status']] ?? (string) $item['status']) ?></span></td>
                    <td data-label="Publicación"><?= $e((string) ($item['published_at'] ?? 'Pendiente')) ?></td>
                    <td data-label="Acciones" class="table-actions">
                        <a class="btn btn-soft admin-soft" href="/admin/news/edit/?id=<?= $e((string) $item['id']) ?>">Editar</a>
                        <form action="/admin/news/" method="post">
                            <input type="hidden" name="_csrf_token" value="<?= $e(SecurityHelper::csrfToken()) ?>">
                            <input type="hidden" name="_action" value="archive">
                            <input type="hidden" name="id" value="<?= $e((string) $item['id']) ?>">
                            <button class="btn btn-danger-soft" type="submit">Archivar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
