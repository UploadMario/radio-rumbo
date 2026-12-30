<?php

declare(strict_types=1);

use App\Helpers\SecurityHelper;

$items = is_array($programs ?? null) ? $programs : [];
$flashSuccess = is_string($flashSuccess ?? null) ? $flashSuccess : null;
$error = is_string($error ?? null) ? $error : null;
$dayLabels = [
    'monday' => 'Lunes',
    'tuesday' => 'Martes',
    'wednesday' => 'Miércoles',
    'thursday' => 'Jueves',
    'friday' => 'Viernes',
    'saturday' => 'Sábado',
    'sunday' => 'Domingo',
];
$adminHeader = [
    'eyebrow' => 'Gestión de programación',
    'title' => 'Programación',
    'description' => 'Ordena horarios y estados de emisión con una lectura clara de la semana.',
    'actions' => [
        ['href' => '/admin/programs/create/', 'label' => 'Nuevo programa', 'variant' => 'primary'],
        ['href' => '/admin/dashboard/', 'label' => 'Volver al panel'],
    ],
];
?>
<?php require dirname(__DIR__, 2) . '/partials/admin-page-header.php'; ?>

<?php if ($flashSuccess !== null): ?><div class="admin-notice"><?= $e($flashSuccess) ?></div><?php endif; ?>
<?php if ($error !== null): ?><div class="admin-error"><?= $e($error) ?></div><?php endif; ?>

<section class="admin-panel admin-list-panel" aria-labelledby="program-list-title">
    <div class="admin-list-toolbar">
        <div><h2 id="program-list-title">Parrilla semanal</h2><p>Busca por programa, día, conductor o estado.</p></div>
        <div class="admin-list-filters">
            <label class="admin-search" for="program-filter">Buscar programación<input id="program-filter" type="search" data-admin-filter aria-controls="program-table" autocomplete="off"></label>
            <label for="program-day-filter">Día<select id="program-day-filter" data-admin-filter-select="day" aria-controls="program-table"><option value="">Todos los días</option><?php foreach ($dayLabels as $dayValue => $dayLabel): ?><option value="<?= $e($dayValue) ?>"><?= $e($dayLabel) ?></option><?php endforeach; ?></select></label>
            <label for="program-status-filter">Estado<select id="program-status-filter" data-admin-filter-select="status" aria-controls="program-table"><option value="">Todos los estados</option><option value="active">Activos</option><option value="inactive">Inactivos</option></select></label>
        </div>
    </div>
    <p class="admin-result-count" data-admin-count="program-table" aria-live="polite"></p>
    <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Listado de programación">
    <table id="program-table">
        <caption class="admin-visually-hidden">Programas de la parrilla semanal</caption>
        <thead><tr><th scope="col">Imagen</th><th scope="col">Programa</th><th scope="col">Día</th><th scope="col">Horario</th><th scope="col">Conductor</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
        <tbody>
            <?php if ($items === []): ?><tr><td colspan="7">No hay programas registrados todavia.</td></tr><?php endif; ?>
            <?php foreach ($items as $item): ?>
                <?php $dayLabel = $dayLabels[(string) $item['day_of_week']] ?? (string) $item['day_of_week']; $isActive = ((int) $item['is_active']) === 1; ?>
                <tr data-admin-row data-filter-day="<?= $e((string) $item['day_of_week']) ?>" data-filter-status="<?= $isActive ? 'active' : 'inactive' ?>" data-search-text="<?= $e((string) ($item['name'] ?? '') . ' ' . $dayLabel . ' ' . ($item['host_name'] ?? '') . ' ' . ($isActive ? 'Activo' : 'Inactivo')) ?>">
                    <td data-label="Imagen">
                        <?php $cover = (string) ($item['cover_path'] ?? ''); ?>
                        <?php if (preg_match('#^/uploads/(?:e2e/)?programs/[a-f0-9]{32}\.(?:jpg|png|webp)$#', $cover) === 1): ?>
                            <img class="admin-thumb" src="<?= $e($cover) ?>" alt="" width="64" height="48" loading="lazy">
                        <?php else: ?>
                            <span class="admin-media-empty">Logo</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Programa"><?= $e((string) $item['name']) ?></td>
                    <td data-label="Día"><?= $e($dayLabel) ?></td>
                    <td data-label="Horario"><?= $e(substr((string) $item['start_time'], 0, 5)) ?> – <?= $e(substr((string) $item['end_time'], 0, 5)) ?></td>
                    <td data-label="Conductor"><?= $e((string) ($item['host_name'] ?? '')) ?></td>
                    <td data-label="Estado"><span class="status-badge <?= $isActive ? 'status-active' : 'status-inactive' ?>"><?= $isActive ? 'Activo' : 'Inactivo' ?></span></td>
                    <td data-label="Acciones" class="table-actions">
                        <a class="btn btn-soft admin-soft" href="/admin/programs/edit/?id=<?= $e((string) $item['id']) ?>">Editar</a>
                        <form action="/admin/programs/" method="post">
                            <input type="hidden" name="_csrf_token" value="<?= $e(SecurityHelper::csrfToken()) ?>">
                            <input type="hidden" name="_action" value="toggle">
                            <input type="hidden" name="id" value="<?= $e((string) $item['id']) ?>">
                            <button class="btn btn-soft admin-soft" type="submit"><?= $isActive ? 'Desactivar' : 'Activar' ?></button>
                        </form>
                        <form action="/admin/programs/" method="post">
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
