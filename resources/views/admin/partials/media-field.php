<?php

declare(strict_types=1);

$mediaArea = is_string($mediaArea ?? null) ? $mediaArea : 'banners';
$mediaInputId = is_string($mediaInputId ?? null) ? $mediaInputId : $mediaArea . '-image';
$mediaInputName = is_string($mediaInputName ?? null) ? $mediaInputName : 'image';
$mediaLabel = is_string($mediaLabel ?? null) ? $mediaLabel : 'Imagen';
$mediaHelpId = is_string($mediaHelpId ?? null) ? $mediaHelpId : $mediaInputId . '-help';
$mediaHelp = is_string($mediaHelp ?? null) ? $mediaHelp : 'Selecciona una imagen JPG, PNG o WebP. El servidor comprobará formato, tamaño y dimensiones.';
$mediaPreviewUrl = is_string($mediaPreviewUrl ?? null) ? trim($mediaPreviewUrl) : '';
$isPublicAsset = preg_match('#^/assets/[A-Za-z0-9._/-]+$#', $mediaPreviewUrl) === 1
    && !str_contains($mediaPreviewUrl, '..');
$isE2eUpload = preg_match(
    '#^/uploads/(?:e2e/)?(?:banners|news|programs|team)/[a-f0-9]{32}\.(?:jpg|png|webp)$#',
    $mediaPreviewUrl
) === 1;
$isPrivateNewsMedia = preg_match('#^/admin/news/media/\?id=[1-9]\d*$#', $mediaPreviewUrl) === 1;
$isExternalImage = preg_match('#^https://#i', $mediaPreviewUrl) === 1;
$mediaPreviewUrl = ($isPublicAsset || $isE2eUpload || $isPrivateNewsMedia || $isExternalImage)
    ? $mediaPreviewUrl
    : '';
$mediaPreviewAlt = is_string($mediaPreviewAlt ?? null) ? $mediaPreviewAlt : 'Imagen actual';
$mediaCurrentLabel = is_string($mediaCurrentLabel ?? null) ? $mediaCurrentLabel : 'Imagen actual';
$mediaRemoveName = is_string($mediaRemoveName ?? null) ? $mediaRemoveName : '';
$mediaRemoveLabel = is_string($mediaRemoveLabel ?? null) ? $mediaRemoveLabel : 'Retirar imagen al guardar';
$mediaReplaceHint = is_string($mediaReplaceHint ?? null) ? $mediaReplaceHint : 'La nueva selección reemplazará esta imagen al guardar.';
$mediaError = is_string($mediaError ?? null) ? $mediaError : '';
$mediaDescribedBy = $mediaHelpId . ($mediaError !== '' ? ' ' . $mediaInputId . '-error' : '');
?>
<div class="admin-media-field">
    <label for="<?= $e($mediaInputId) ?>"><?= $e($mediaLabel) ?>
        <input id="<?= $e($mediaInputId) ?>" data-media-image data-media-area="<?= $e($mediaArea) ?>" type="file" name="<?= $e($mediaInputName) ?>" accept="image/jpeg,image/png,image/webp" aria-describedby="<?= $e($mediaDescribedBy) ?>">
        <small id="<?= $e($mediaHelpId) ?>" class="admin-field-help"><?= $e($mediaHelp) ?></small>
        <?php if ($mediaError !== ''): ?><small id="<?= $e($mediaInputId . '-error') ?>" class="admin-field-error" role="alert"><?= $e($mediaError) ?></small><?php endif; ?>
    </label>
    <?php if ($mediaPreviewUrl !== ''): ?>
        <div class="admin-media-current">
            <div class="admin-media-current__heading"><strong><?= $e($mediaCurrentLabel) ?></strong><span class="status-badge status-active">Disponible</span></div>
            <img src="<?= $e($mediaPreviewUrl) ?>" alt="<?= $e($mediaPreviewAlt) ?>" loading="lazy" width="192" height="108">
            <?php if ($mediaRemoveName !== ''): ?>
                <label class="admin-media-remove"><input type="checkbox" name="<?= $e($mediaRemoveName) ?>" value="1"> <?= $e($mediaRemoveLabel) ?></label>
            <?php else: ?>
                <small class="admin-field-help"><?= $e($mediaReplaceHint) ?></small>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
