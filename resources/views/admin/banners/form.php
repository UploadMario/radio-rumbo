<?php

declare(strict_types=1);

use App\Helpers\SecurityHelper;
use App\Validators\BannerValidator;

$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$action = is_string($action ?? null) ? $action : '/admin/banners/create/';
$heading = is_string($heading ?? null) ? $heading : 'Banner';
$adminHeader = [
    'eyebrow' => 'Comunicación comercial',
    'title' => $heading,
    'description' => 'Configura imagen, ubicación, enlace y vigencia de la promoción.',
    'actions' => [['href' => '/admin/banners/', 'label' => 'Volver a banners']],
];
?>
<?php require dirname(__DIR__, 2) . '/partials/admin-page-header.php'; ?>
<section class="admin-panel">
    <?php if (isset($errors['_form'])): ?><div class="admin-error"><?= $e((string) $errors['_form']) ?></div><?php endif; ?>
    <form class="admin-form" action="<?= $e($action) ?>" method="post" enctype="multipart/form-data">
        <input type="hidden" name="_csrf_token" value="<?= $e(SecurityHelper::csrfToken()) ?>">
        <label>Titulo<input name="title" value="<?= $e((string) ($old['title'] ?? '')) ?>"><?php if (isset($errors['title'])): ?><small><?= $e((string) $errors['title']) ?></small><?php endif; ?></label>
        <label>Subtitulo<textarea name="subtitle" rows="3"><?= $e((string) ($old['subtitle'] ?? '')) ?></textarea></label>
        <label>Imagen manual o URL HTTPS<input name="image_path" value="<?= $e((string) ($old['image_path'] ?? '')) ?>"><?php if (isset($errors['image_path'])): ?><small><?= $e((string) $errors['image_path']) ?></small><?php endif; ?></label>
        <label>Subir imagen (JPG, PNG o WebP; máximo 5 MB)<input data-banner-image type="file" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="banner-image-help banner-image-error"><small id="banner-image-help">Puedes arrastrar una imagen o seleccionarla. El servidor comprobará formato, tamaño y dimensiones.</small><?php if (isset($errors['image'])): ?><small id="banner-image-error" role="alert"><?= $e((string) $errors['image']) ?></small><?php endif; ?></label>
        <label>Enlace HTTPS<input name="link_url" value="<?= $e((string) ($old['link_url'] ?? '')) ?>"><?php if (isset($errors['link_url'])): ?><small><?= $e((string) $errors['link_url']) ?></small><?php endif; ?></label>
        <label>Posicion<select name="position"><?php foreach (BannerValidator::POSITIONS as $value): ?><option value="<?= $e($value) ?>" <?= ($old['position'] ?? '') === $value ? 'selected' : '' ?>><?= $e($value) ?></option><?php endforeach; ?></select></label>
        <label>Estado<select name="status"><?php foreach (BannerValidator::STATUSES as $value): ?><option value="<?= $e($value) ?>" <?= ($old['status'] ?? '') === $value ? 'selected' : '' ?>><?= $e($value) ?></option><?php endforeach; ?></select></label>
        <label>Inicio<input type="datetime-local" name="start_at" value="<?= $e(str_replace(' ', 'T', (string) ($old['start_at'] ?? ''))) ?>"></label>
        <label>Fin<input type="datetime-local" name="end_at" value="<?= $e(str_replace(' ', 'T', (string) ($old['end_at'] ?? ''))) ?>"><?php if (isset($errors['end_at'])): ?><small><?= $e((string) $errors['end_at']) ?></small><?php endif; ?></label>
        <label>Orden<input type="number" min="0" name="display_order" value="<?= $e((string) ($old['display_order'] ?? '0')) ?>"></label>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Guardar banner</button><a class="btn btn-soft admin-soft" href="/admin/banners/">Cancelar</a></div>
    </form>
</section>
