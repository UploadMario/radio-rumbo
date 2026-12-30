<?php

declare(strict_types=1);

use App\Helpers\SecurityHelper;

$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$action = is_string($action ?? null) ? $action : '/admin/programs/create/';
$heading = is_string($heading ?? null) ? $heading : 'Programa';
$programProfiles = is_array($programProfiles ?? null) ? $programProfiles : [];
$programMediaEnabled = ($programMediaEnabled ?? false) === true;
$currentCover = (string) ($old['cover_path'] ?? '');
$currentCover = (preg_match('#^/uploads/(?:e2e/)?programs/[a-f0-9]{32}\\.(?:jpg|png|webp)$#', $currentCover) === 1
    || (preg_match('#^/assets/[A-Za-z0-9._/-]+$#', $currentCover) === 1 && !str_contains($currentCover, '..')))
    ? $currentCover
    : '';
$mediaArea = 'programs';
$mediaInputId = 'program-image';
$mediaLabel = 'Carátula del programa (opcional)';
$mediaHelpId = 'program-image-help';
$mediaHelp = 'Arrastra una carátula o selecciónala. JPG, PNG o WebP; máximo 5 MB. Puede compartirse entre emisiones.';
$mediaPreviewUrl = $currentCover;
$mediaPreviewAlt = (string) ($old['cover_alt'] ?? 'Carátula del programa');
$mediaCurrentLabel = 'Carátula actual';
$mediaRemoveName = 'remove_cover';
$mediaRemoveLabel = 'Retirar carátula al guardar';
$mediaError = isset($errors['image']) ? (string) $errors['image'] : '';
$days = [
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
    'title' => $heading,
    'description' => 'Define el horario, conductor y estado sin perder las validaciones del servidor.',
    'actions' => [['href' => '/admin/programs/', 'label' => 'Volver a programación']],
];
?>
<?php require dirname(__DIR__, 2) . '/partials/admin-page-header.php'; ?>

<section class="admin-panel">
    <?php if (isset($errors['_form'])): ?><div class="admin-error"><?= $e((string) $errors['_form']) ?></div><?php endif; ?>
    <form class="admin-form" action="<?= $e($action) ?>" method="post" enctype="multipart/form-data">
        <input type="hidden" name="_csrf_token" value="<?= $e(SecurityHelper::csrfToken()) ?>">
        <?php if (isset($old['id'])): ?><input type="hidden" name="id" value="<?= $e((string) $old['id']) ?>"><?php endif; ?>

        <label>Nombre
            <input type="text" name="name" value="<?= $e((string) ($old['name'] ?? '')) ?>">
            <?php if (isset($errors['name'])): ?><small><?= $e((string) $errors['name']) ?></small><?php endif; ?>
        </label>
        <label>Slug
            <input type="text" name="slug" value="<?= $e((string) ($old['slug'] ?? '')) ?>" placeholder="Se genera automaticamente si queda vacio">
        </label>
        <label>Descripcion
            <textarea name="description" rows="4"><?= $e((string) ($old['description'] ?? '')) ?></textarea>
        </label>
        <?php if ($programMediaEnabled): ?>
            <fieldset class="admin-fieldset">
                <legend>Identidad multimedia</legend>
                <p class="admin-field-help">Una misma carátula puede compartirse entre varias emisiones del mismo programa.</p>
                <label>Programa con identidad compartida
                    <select name="program_profile_id">
                        <option value="">Crear o conservar identidad propia</option>
                        <?php foreach ($programProfiles as $profile): ?>
                            <option value="<?= $e((string) ($profile['id'] ?? '')) ?>" <?= (string) ($old['program_profile_id'] ?? '') === (string) ($profile['id'] ?? '') ? 'selected' : '' ?>><?= $e((string) ($profile['name'] ?? 'Programa')) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['program_profile_id'])): ?><small><?= $e((string) $errors['program_profile_id']) ?></small><?php endif; ?>
                </label>
                <?php require dirname(__DIR__) . '/partials/media-field.php'; ?>
                <label>Texto alternativo
                    <input type="text" name="cover_alt" maxlength="180" value="<?= $e((string) ($old['cover_alt'] ?? '')) ?>">
                    <?php if (isset($errors['cover_alt'])): ?><small><?= $e((string) $errors['cover_alt']) ?></small><?php endif; ?>
                </label>
            </fieldset>
        <?php endif; ?>
        <label>Conductor
            <input type="text" name="host_name" value="<?= $e((string) ($old['host_name'] ?? '')) ?>" placeholder="Conductor principal">
        </label>
        <label>Dia
            <select name="day_of_week">
                <?php foreach ($days as $value => $label): ?>
                    <option value="<?= $e($value) ?>" <?= ($old['day_of_week'] ?? 'monday') === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['day_of_week'])): ?><small><?= $e((string) $errors['day_of_week']) ?></small><?php endif; ?>
        </label>
        <label>Hora inicio
            <input type="time" name="start_time" value="<?= $e(substr((string) ($old['start_time'] ?? '06:00'), 0, 5)) ?>">
            <?php if (isset($errors['start_time'])): ?><small><?= $e((string) $errors['start_time']) ?></small><?php endif; ?>
        </label>
        <label>Hora fin
            <input type="time" name="end_time" value="<?= $e(substr((string) ($old['end_time'] ?? '09:00'), 0, 5)) ?>">
            <?php if (isset($errors['end_time'])): ?><small><?= $e((string) $errors['end_time']) ?></small><?php endif; ?>
        </label>
        <label>Categoria
            <input type="text" name="category" value="<?= $e((string) ($old['category'] ?? '')) ?>">
        </label>
        <label>Orden
            <input type="number" min="0" name="display_order" value="<?= $e((string) ($old['display_order'] ?? '0')) ?>">
        </label>
        <label>Estado
            <select name="is_active">
                <option value="1" <?= (string) ($old['is_active'] ?? '1') === '1' ? 'selected' : '' ?>>Activo</option>
                <option value="0" <?= (string) ($old['is_active'] ?? '1') === '0' ? 'selected' : '' ?>>Inactivo</option>
            </select>
        </label>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Guardar programa</button><a class="btn btn-soft admin-soft" href="/admin/programs/">Cancelar</a></div>
    </form>
</section>
