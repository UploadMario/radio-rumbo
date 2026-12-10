<?php

declare(strict_types=1);

use App\Helpers\SecurityHelper;

$items = is_array($notices ?? null) ? $notices : [];
$flashSuccess = is_string($flashSuccess ?? null) ? $flashSuccess : null;
$error = is_string($error ?? null) ? $error : null;
$statusLabels = ['active' => 'Vigente', 'inactive' => 'Inactivo', 'draft' => 'Programado', 'archived' => 'Archivado'];
$adminHeader = [
    'eyebrow' => 'Comunicación prioritaria',
    'title' => 'Avisos urgentes',
    'description' => 'Programa y revisa los comunicados que deben aparecer en la web pública.',
    'actions' => [
        ['href' => '/admin/urgent-notices/create/', 'label' => 'Nuevo aviso', 'variant' => 'primary'],
        ['href' => '/admin/dashboard/', 'label' => 'Volver al panel'],
    ],
];
?>
<?php require dirname(__DIR__, 2) . '/partials/admin-page-header.php'; ?>
<?php if ($flashSuccess !== null): ?><div class="admin-notice"><?= $e($flashSuccess) ?></div><?php endif; ?>
<?php if ($error !== null): ?><div class="admin-error"><?= $e($error) ?></div><?php endif; ?>
<section class="admin-panel admin-list-panel" aria-labelledby="notice-list-title">
    <div class="admin-list-toolbar">
        <div><h2 id="notice-list-title">Comunicados programados</h2><p>Busca por título, tipo o estado de vigencia.</p></div>
        <label class="admin-search" for="notice-filter">Buscar avisos<input id="notice-filter" type="search" data-admin-filter aria-controls="notice-table" autocomplete="off"></label>
    </div>
    <p class="admin-result-count" data-admin-count="notice-table" aria-live="polite"></p>
    <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Listado de avisos urgentes">
    <table id="notice-table">
        <caption class="admin-visually-hidden">Avisos urgentes</caption>
        <thead><tr><th scope="col">Título</th><th scope="col">Tipo</th><th scope="col">Estado</th><th scope="col">Vigencia</th><th scope="col">Acciones</th></tr></thead>
        <tbody>
            <?php if ($items === []): ?><tr><td colspan="5">No hay avisos registrados.</td></tr><?php endif; ?>
            <?php foreach ($items as $item): ?>
                <?php $status = (string) ($item['status'] ?? ''); ?>
                <tr data-admin-row data-search-text="<?= $e((string) ($item['title'] ?? '') . ' ' . ($item['type'] ?? '') . ' ' . $status) ?>">
                    <td data-label="Título"><?= $e((string) $item['title']) ?></td>
                    <td data-label="Tipo"><?= $e((string) $item['type']) ?></td>
                    <td data-label="Estado"><span class="status-badge status-<?= $e($status) ?>"><?= $e($statusLabels[$status] ?? $status) ?></span></td>
                    <td data-label="Vigencia"><?= $e((string) ($item['start_at'] ?? '')) ?> / <?= $e((string) ($item['end_at'] ?? '')) ?></td>
                    <td data-label="Acciones" class="table-actions">
                        <a class="btn btn-soft admin-soft" href="/admin/urgent-notices/edit/?id=<?= $e((string) $item['id']) ?>">Editar</a>
                        <form action="/admin/urgent-notices/" method="post"><input type="hidden" name="_csrf_token" value="<?= $e(SecurityHelper::csrfToken()) ?>"><input type="hidden" name="_action" value="toggle"><input type="hidden" name="id" value="<?= $e((string) $item['id']) ?>"><button class="btn btn-soft admin-soft" type="submit">Activar / desactivar</button></form>
                        <form action="/admin/urgent-notices/" method="post"><input type="hidden" name="_csrf_token" value="<?= $e(SecurityHelper::csrfToken()) ?>"><input type="hidden" name="_action" value="archive"><input type="hidden" name="id" value="<?= $e((string) $item['id']) ?>"><button class="btn btn-danger-soft" type="submit">Archivar</button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
