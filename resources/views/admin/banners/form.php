<?php

declare(strict_types=1);

use App\Helpers\SecurityHelper;
use App\Validators\BannerValidator;

$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$action = is_string($action ?? null) ? $action : '/admin/banners/create/';
$heading = is_string($heading ?? null) ? $heading : 'Banner';
$imagePath = trim((string) ($old['image_path'] ?? ''));
$imagePreviewUrl = preg_match('#^/uploads/(?:e2e/)?banners/[a-f0-9]{32}\.(?:jpg|png|webp)$#', $imagePath) === 1
    || (preg_match('#^/assets/[A-Za-z0-9._/-]+$#', $imagePath) === 1 && !str_contains($imagePath, '..'))
    || preg_match('#^https://#i', $imagePath) === 1
    ? $imagePath
    : '';
$mediaArea = 'banners';
$mediaInputId = 'banner-image';
$mediaLabel = 'Subir imagen (opcional)';
$mediaHelpId = 'banner-image-help';
$mediaHelp = 'Arrastra una imagen o selecciónala. JPG, PNG o WebP; máximo 5 MB. El servidor comprobará formato, tamaño y dimensiones.';
$mediaPreviewUrl = $imagePreviewUrl;
$mediaPreviewAlt = (string) ($old['title'] ?? 'Banner');
$mediaCurrentLabel = 'Imagen actual';
$mediaReplaceHint = 'La nueva selección reemplazará esta imagen al guardar.';
$mediaError = isset($errors['image']) ? (string) $errors['image'] : '';
$adminHeader = [
    'eyebrow' => 'Comunicación comercial',
    'title' => $heading,
    'description' => 'Carga la pieza gráfica panorámica y define cómo se publica en Inicio.',
    'actions' => [['href' => '/admin/banners/', 'label' => 'Volver a banners']],
];
?>
<?php require dirname(__DIR__, 2) . '/partials/admin-page-header.php'; ?>
<section class="admin-panel">
    <?php if (isset($errors['_form'])): ?><div class="admin-error"><?= $e((string) $errors['_form']) ?></div><?php endif; ?>
    <form class="admin-form" action="<?= $e($action) ?>" method="post" enctype="multipart/form-data">
        <input type="hidden" name="_csrf_token" value="<?= $e(SecurityHelper::csrfToken()) ?>">
        <label>Nombre interno de campaña<input name="title" required value="<?= $e((string) ($old['title'] ?? '')) ?>"><?php if (isset($errors['title'])): ?><small><?= $e((string) $errors['title']) ?></small><?php endif; ?></label>
        <label>Texto alternativo<textarea name="subtitle" rows="2" maxlength="255"><?= $e((string) ($old['subtitle'] ?? '')) ?></textarea><small>Describe la imagen para lectores de pantalla. No se muestra como texto superpuesto.</small></label>
        <label>Imagen manual o URL HTTPS<input name="image_path" value="<?= $e((string) ($old['image_path'] ?? '')) ?>"><?php if (isset($errors['image_path'])): ?><small><?= $e((string) $errors['image_path']) ?></small><?php endif; ?></label>
        <?php require dirname(__DIR__) . '/partials/media-field.php'; ?>
        <label>Enlace opcional HTTPS<input type="url" name="link_url" value="<?= $e((string) ($old['link_url'] ?? '')) ?>"><?php if (isset($errors['link_url'])): ?><small><?= $e((string) $errors['link_url']) ?></small><?php endif; ?></label>
        <label>Estado<select name="status"><?php foreach (BannerValidator::STATUSES as $value): ?><option value="<?= $e($value) ?>" <?= ($old['status'] ?? '') === $value ? 'selected' : '' ?>><?= $e($value) ?></option><?php endforeach; ?></select></label>
        <label>Inicio<input type="datetime-local" name="start_at" value="<?= $e(str_replace(' ', 'T', (string) ($old['start_at'] ?? ''))) ?>"></label>
        <label>Fin<input type="datetime-local" name="end_at" value="<?= $e(str_replace(' ', 'T', (string) ($old['end_at'] ?? ''))) ?>"><?php if (isset($errors['end_at'])): ?><small><?= $e((string) $errors['end_at']) ?></small><?php endif; ?></label>
        <label>Orden de aparición<input type="number" min="0" name="display_order" value="<?= $e((string) ($old['display_order'] ?? '0')) ?>"><small>Los números menores aparecen primero en el carrusel.</small></label>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Guardar banner</button><a class="btn btn-soft admin-soft" href="/admin/banners/">Cancelar</a></div>
    </form>
</section>
