<?php

declare(strict_types=1);

use App\Helpers\SecurityHelper;

$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$action = is_string($action ?? null) ? $action : '/admin/team/create/';
$heading = is_string($heading ?? null) ? $heading : 'Integrante';
$adminHeader = [
    'eyebrow' => 'Gestión de equipo',
    'title' => $heading,
    'description' => 'Administra la presentación, biografía y fotografía del integrante.',
    'actions' => [['href' => '/admin/team/', 'label' => 'Volver a equipo']],
];
?>
<?php require dirname(__DIR__, 2) . '/partials/admin-page-header.php'; ?>
<section class="admin-panel">
    <?php if (isset($errors['_form'])): ?><div class="admin-error"><?= $e((string) $errors['_form']) ?></div><?php endif; ?>
    <form class="admin-form" action="<?= $e($action) ?>" method="post" enctype="multipart/form-data">
        <input type="hidden" name="_csrf_token" value="<?= $e(SecurityHelper::csrfToken()) ?>">
        <?php if (isset($old['id'])): ?><input type="hidden" name="id" value="<?= $e((string) $old['id']) ?>"><?php endif; ?>
        <label>Nombre<input type="text" name="name" value="<?= $e((string) ($old['name'] ?? '')) ?>"><?php if (isset($errors['name'])): ?><small><?= $e((string) $errors['name']) ?></small><?php endif; ?></label>
        <label>Rol<input type="text" name="role" value="<?= $e((string) ($old['role'] ?? '')) ?>"><?php if (isset($errors['role'])): ?><small><?= $e((string) $errors['role']) ?></small><?php endif; ?></label>
        <label>Programa asociado<input type="text" name="program_name" value="<?= $e((string) ($old['program_name'] ?? '')) ?>"></label>
        <label>Biografia<textarea name="bio" rows="4"><?= $e((string) ($old['bio'] ?? '')) ?></textarea></label>
        <label>Foto o avatar existente<input type="text" name="photo_path" value="<?= $e((string) ($old['photo_path'] ?? '')) ?>" placeholder="/assets/img/radio-rumbo-logo.png"><?php if (isset($errors['photo_path'])): ?><small><?= $e((string) $errors['photo_path']) ?></small><?php endif; ?></label>
        <label>Subir foto (JPG, PNG o WebP; máximo 5 MB)<input data-media-image data-media-area="team" type="file" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="team-image-help"><small id="team-image-help">La carga reemplaza la ruta manual cuando se guarda. El servidor comprobará formato, tamaño y dimensiones.</small></label>
        <?php if ((string) ($old['photo_path'] ?? '') !== ''): ?>
            <div class="admin-media-current">
                <span>Foto actual</span>
                <img src="<?= $e((string) $old['photo_path']) ?>" alt="Foto actual de <?= $e((string) ($old['name'] ?? 'integrante')) ?>" loading="lazy">
                <label><input type="checkbox" name="remove_photo" value="1"> Retirar foto al guardar</label>
            </div>
        <?php endif; ?>
        <label>Facebook HTTPS<input type="url" name="facebook_url" value="<?= $e((string) ($old['facebook_url'] ?? '')) ?>"><?php if (isset($errors['facebook_url'])): ?><small><?= $e((string) $errors['facebook_url']) ?></small><?php endif; ?></label>
        <label>Instagram HTTPS<input type="url" name="instagram_url" value="<?= $e((string) ($old['instagram_url'] ?? '')) ?>"><?php if (isset($errors['instagram_url'])): ?><small><?= $e((string) $errors['instagram_url']) ?></small><?php endif; ?></label>
        <label>Orden<input type="number" min="0" name="display_order" value="<?= $e((string) ($old['display_order'] ?? '0')) ?>"></label>
        <label>Estado<select name="is_active"><option value="1" <?= (string) ($old['is_active'] ?? '1') === '1' ? 'selected' : '' ?>>Activo</option><option value="0" <?= (string) ($old['is_active'] ?? '1') === '0' ? 'selected' : '' ?>>Inactivo</option></select></label>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Guardar integrante</button><a class="btn btn-soft admin-soft" href="/admin/team/">Cancelar</a></div>
    </form>
</section>
