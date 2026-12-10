<?php

declare(strict_types=1);

use App\Helpers\SecurityHelper;

$items = is_array($banners ?? null) ? $banners : [];
$flashSuccess = is_string($flashSuccess ?? null) ? $flashSuccess : null;
$error = is_string($error ?? null) ? $error : null;
$positionLabels = ['home_hero' => 'Inicio, zona principal', 'home_middle' => 'Inicio, zona intermedia'];
$statusLabels = ['active' => 'Activo', 'inactive' => 'Inactivo', 'draft' => 'Borrador', 'archived' => 'Archivado'];
$adminHeader = [
    'eyebrow' => 'Comunicación comercial',
    'title' => 'Banners',
    'description' => 'Gestiona promociones por ubicación, vigencia y prioridad de publicación.',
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
    <div class="admin-list-toolbar">
        <div><h2 id="banner-list-title">Promociones publicadas</h2><p>Las imágenes se sirven en las zonas activas del portal.</p></div>
        <label class="admin-search" for="banner-filter">Buscar banners<input id="banner-filter" type="search" data-admin-filter aria-controls="banner-table" autocomplete="off"></label>
    </div>
    <p class="admin-result-count" data-admin-count="banner-table" aria-live="polite"></p>
    <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Listado de banners">
    <table id="banner-table">
        <caption class="admin-visually-hidden">Banners publicitarios</caption>
        <thead><tr><th scope="col">Título</th><th scope="col">Ubicación</th><th scope="col">Estado</th><th scope="col">Vigencia</th><th scope="col">Acciones</th></tr></thead>
        <tbody>
            <?php if ($items === []): ?><tr><td colspan="5">No hay banners registrados.</td></tr><?php endif; ?>
            <?php foreach ($items as $item): ?>
                <?php $position = (string) ($item['position'] ?? ''); $status = (string) ($item['status'] ?? ''); ?>
                <tr data-admin-row data-search-text="<?= $e((string) ($item['title'] ?? '') . ' ' . $position . ' ' . $status) ?>">
                    <td data-label="Título"><?= $e((string) $item['title']) ?></td>
                    <td data-label="Ubicación"><?= $e($positionLabels[$position] ?? $position) ?></td>
                    <td data-label="Estado"><span class="status-badge status-<?= $e($status) ?>"><?= $e($statusLabels[$status] ?? $status) ?></span></td>
                    <td data-label="Vigencia"><?= $e((string) ($item['start_at'] ?? '')) ?> / <?= $e((string) ($item['end_at'] ?? '')) ?></td>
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
