<?php

declare(strict_types=1);

use App\Helpers\SecurityHelper;

$items = is_array($teamMembers ?? null) ? $teamMembers : [];
$flashSuccess = is_string($flashSuccess ?? null) ? $flashSuccess : null;
$error = is_string($error ?? null) ? $error : null;
$adminHeader = [
    'eyebrow' => 'Gestión de equipo',
    'title' => 'Equipo',
    'description' => 'Mantén visibles los perfiles y su orden de aparición en el portal.',
    'actions' => [
        ['href' => '/admin/team/create/', 'label' => 'Nuevo integrante', 'variant' => 'primary'],
        ['href' => '/admin/dashboard/', 'label' => 'Volver al panel'],
    ],
];
?>
<?php require dirname(__DIR__, 2) . '/partials/admin-page-header.php'; ?>
<?php if ($flashSuccess !== null): ?><div class="admin-notice"><?= $e($flashSuccess) ?></div><?php endif; ?>
<?php if ($error !== null): ?><div class="admin-error"><?= $e($error) ?></div><?php endif; ?>
<section class="admin-panel admin-list-panel" aria-labelledby="team-list-title">
    <div class="admin-list-toolbar">
        <div><h2 id="team-list-title">Perfiles publicados</h2><p>Busca por nombre, rol o programa asociado.</p></div>
        <label class="admin-search" for="team-filter">Buscar integrantes<input id="team-filter" type="search" data-admin-filter aria-controls="team-table" autocomplete="off"></label>
    </div>
    <p class="admin-result-count" data-admin-count="team-table" aria-live="polite"></p>
    <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Listado de integrantes">
    <table id="team-table">
        <caption class="admin-visually-hidden">Integrantes del equipo</caption>
        <thead><tr><th scope="col">Imagen</th><th scope="col">Nombre</th><th scope="col">Rol</th><th scope="col">Programa</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
        <tbody>
            <?php if ($items === []): ?><tr><td colspan="6">No hay integrantes registrados todavia.</td></tr><?php endif; ?>
            <?php foreach ($items as $item): ?>
                <?php $isActive = ((int) $item['is_active']) === 1; ?>
                <tr data-admin-row data-search-text="<?= $e((string) ($item['name'] ?? '') . ' ' . ($item['role'] ?? '') . ' ' . ($item['program_name'] ?? '')) ?>">
                    <td data-label="Imagen">
                        <?php $photoPath = (string) ($item['photo_path'] ?? ''); ?>
                        <?php if (preg_match('#^/uploads/(?:e2e/)?team/[a-f0-9]{32}\.(?:jpg|png|webp)$#', $photoPath) === 1): ?>
                            <img class="admin-thumb" src="<?= $e($photoPath) ?>" alt="" width="48" height="48" loading="lazy">
                        <?php else: ?>
                            <span class="admin-media-empty">Avatar</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Nombre"><?= $e((string) $item['name']) ?></td>
                    <td data-label="Rol"><?= $e((string) $item['role']) ?></td>
                    <td data-label="Programa"><?= $e((string) $item['program_name']) ?></td>
                    <td data-label="Estado"><span class="status-badge <?= $isActive ? 'status-active' : 'status-inactive' ?>"><?= $isActive ? 'Activo' : 'Inactivo' ?></span></td>
                    <td data-label="Acciones" class="table-actions">
                        <a class="btn btn-soft admin-soft" href="/admin/team/edit/?id=<?= $e((string) $item['id']) ?>">Editar</a>
                        <form action="/admin/team/" method="post">
                            <input type="hidden" name="_csrf_token" value="<?= $e(SecurityHelper::csrfToken()) ?>">
                            <input type="hidden" name="_action" value="toggle">
                            <input type="hidden" name="id" value="<?= $e((string) $item['id']) ?>">
                            <button class="btn btn-soft admin-soft" type="submit"><?= $isActive ? 'Desactivar' : 'Activar' ?></button>
                        </form>
                        <form action="/admin/team/" method="post">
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
