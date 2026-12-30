<?php

declare(strict_types=1);

use App\Helpers\SecurityHelper;

$items = is_array($banners ?? null) ? $banners : [];
$flashSuccess = is_string($flashSuccess ?? null) ? $flashSuccess : null;
$error = is_string($error ?? null) ? $error : null;
$statusLabels = ['active' => 'Activo', 'inactive' => 'Inactivo', 'draft' => 'Borrador', 'archived' => 'Archivado'];
$adminHeader = [
    'eyebrow' => 'Comunicación comercial',
    'title' => 'Banners',
    'description' => 'Gestiona las piezas gráficas que aparecen exclusivamente en Inicio.',
    'actions' => [
        ['href' => '/admin/banners/create/', 'label' => 'Nuevo banner', 'variant' => 'primary'],
        ['href' => '/admin/dashboard/', 'label' => 'Volver al panel'],
    ],
];
?>
<?php require dirname(__DIR__, 2) . '/partials/admin-page-header.php'; ?>
<?php if ($flashSuccess !== null): ?><div class="admin-notice"><?= $e($flashSuccess) ?></div><?php endif; ?>
<?php if ($error !== null): ?><div class="admin-error"><?= $e($error) ?></div><?php endif; ?>
<section class="admin-panel admin-list-panel" aria-labelledby="banner-list-title">
    <section class="admin-banner-preview" aria-labelledby="banner-preview-title">
        <div class="admin-list-toolbar"><div><h2 id="banner-preview-title">Vista previa pública</h2><p>La publicidad se presenta como una pieza panorámica, sin texto duplicado.</p></div></div>
        <?php $previewItems = array_values(array_filter($items, static fn (array $item): bool => (string) ($item['status'] ?? '') === 'active' && trim((string) ($item['image_path'] ?? '')) !== '')); ?>
        <?php if ($previewItems !== []): ?>
            <div class="splide" data-admin-banner-preview role="region" aria-roledescription="carrusel" aria-label="Vista previa de publicidad">
                <div class="splide__track"><ul class="splide__list">
                    <?php foreach ($previewItems as $item): ?><li class="splide__slide"><img src="<?= $e((string) $item['image_path']) ?>" width="1520" height="400" alt="<?= $e((string) ($item['title'] ?? 'Campaña')) ?>" loading="lazy"></li><?php endforeach; ?>
                </ul></div>
            </div>
        <?php else: ?><p class="admin-empty-state">No hay piezas activas con imagen para previsualizar.</p><?php endif; ?>
    </section>
    <div class="admin-list-toolbar">
        <div><h2 id="banner-list-title">Promociones publicadas</h2><p>Las imágenes se sirven en las zonas activas del portal.</p></div>
        <label class="admin-search" for="banner-filter">Buscar banners<input id="banner-filter" type="search" data-admin-filter aria-controls="banner-table" autocomplete="off"></label>
    </div>
    <p class="admin-result-count" data-admin-count="banner-table" aria-live="polite"></p>
    <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Listado de banners">
    <table id="banner-table">
        <caption class="admin-visually-hidden">Banners publicitarios</caption>
        <thead><tr><th scope="col">Imagen</th><th scope="col">Campaña</th><th scope="col">Estado</th><th scope="col">Vigencia</th><th scope="col">Orden</th><th scope="col">Acciones</th></tr></thead>
        <tbody>
            <?php if ($items === []): ?><tr><td colspan="6">No hay campañas registradas.</td></tr><?php endif; ?>
            <?php foreach ($items as $item): ?>
                <?php $status = (string) ($item['status'] ?? ''); ?>
                <tr data-admin-row data-search-text="<?= $e((string) ($item['title'] ?? '') . ' ' . $status) ?>">
                    <td data-label="Imagen">
                        <?php $imagePath = (string) ($item['image_path'] ?? ''); ?>
                        <?php if (preg_match('#^/uploads/(?:e2e/)?banners/[a-f0-9]{32}\.(?:jpg|png|webp)$#', $imagePath) === 1): ?>
                            <img class="admin-thumb admin-thumb--banner" src="<?= $e($imagePath) ?>" alt="" width="96" height="54" loading="lazy">
                        <?php else: ?>
                            <span class="admin-media-empty">Sin imagen</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Campaña"><?= $e((string) $item['title']) ?></td>
                    <td data-label="Estado"><span class="status-badge status-<?= $e($status) ?>"><?= $e($statusLabels[$status] ?? $status) ?></span></td>
                    <td data-label="Vigencia"><?= $e((string) ($item['start_at'] ?? '')) ?> / <?= $e((string) ($item['end_at'] ?? '')) ?></td>
                    <td data-label="Orden"><?= $e((string) ($item['display_order'] ?? '0')) ?></td>
                    <td data-label="Acciones" class="table-actions">
                        <a class="btn btn-soft admin-soft" href="/admin/banners/edit/?id=<?= $e((string) $item['id']) ?>">Editar</a>
                        <form action="/admin/banners/" method="post"><input type="hidden" name="_csrf_token" value="<?= $e(SecurityHelper::csrfToken()) ?>"><input type="hidden" name="_action" value="toggle"><input type="hidden" name="id" value="<?= $e((string) $item['id']) ?>"><button class="btn btn-soft admin-soft" type="submit">Activar / desactivar</button></form>
                        <form action="/admin/banners/" method="post"><input type="hidden" name="_csrf_token" value="<?= $e(SecurityHelper::csrfToken()) ?>"><input type="hidden" name="_action" value="archive"><input type="hidden" name="id" value="<?= $e((string) $item['id']) ?>"><button class="btn btn-danger-soft" type="submit">Archivar</button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
