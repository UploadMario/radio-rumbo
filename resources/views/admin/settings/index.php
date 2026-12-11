<?php

declare(strict_types=1);

use App\Helpers\SecurityHelper;

$values = is_array($settingsValues ?? null) ? $settingsValues : [];
$errors = is_array($errors ?? null) ? $errors : [];
$canEdit = (bool) ($canEditSettings ?? false);
$flashSuccess = is_string($flashSuccess ?? null) ? $flashSuccess : null;
$error = is_string($error ?? null) ? $error : null;
$fields = [
    'Identidad de la radio' => [
        'RADIO_NAME' => 'Nombre de la radio',
        'RADIO_TAGLINE' => 'Lema',
        'RADIO_LOCATION' => 'Ubicación',
    ],
    'Transmisión en vivo' => [
        'stream_audio_url' => 'URL de audio en vivo',
        'live_video_widget_url' => 'URL de video en vivo',
    ],
    'Redes y Facebook' => [
        'facebook_page_url' => 'URL de Facebook',
        'facebook_page_id' => 'ID de página Facebook',
        'facebook_page_plugin_url' => 'URL plugin de Facebook',
    ],
    'Contacto' => [
        'WHATSAPP_CABINA' => 'WhatsApp de cabina',
        'WHATSAPP_PUBLICIDAD' => 'WhatsApp de publicidad',
        'RADIO_EMAIL' => 'Correo institucional',
    ],
    'Campaña institucional (opcional)' => [
        'campaign_popup_enabled' => 'Activar campaña (0/1)',
        'campaign_popup_id' => 'Identificador de campaña',
        'campaign_popup_image_url' => 'Ruta local de la imagen',
        'campaign_popup_image_alt' => 'Texto alternativo',
        'campaign_popup_start_at' => 'Inicio (AAAA-MM-DD HH:MM)',
        'campaign_popup_end_at' => 'Fin (AAAA-MM-DD HH:MM)',
    ],
];
$adminHeader = [
    'eyebrow' => 'Sistema',
    'title' => 'Configuración general',
    'description' => 'Actualiza la identidad y los canales públicos que utiliza la emisora.',
    'actions' => [['href' => '/admin/dashboard/', 'label' => 'Volver al panel']],
];
?>
<?php require dirname(__DIR__, 2) . '/partials/admin-page-header.php'; ?>
<?php if ($flashSuccess !== null): ?><div class="admin-notice"><?= $e($flashSuccess) ?></div><?php endif; ?>
<?php if ($error !== null): ?><div class="admin-error"><?= $e($error) ?></div><?php endif; ?>
<?php if (isset($errors['_form'])): ?><div class="admin-error"><?= $e((string) $errors['_form']) ?></div><?php endif; ?>
<section class="admin-panel">
    <p class="admin-muted">La configuración del entorno sigue funcionando como fallback. Los cambios guardados aquí afectan la web pública.</p>
    <?php if (!$canEdit): ?><p class="admin-notice"><strong>Vista de solo lectura:</strong> solo Super Admin puede modificar configuraciones críticas.</p><?php endif; ?>
    <form class="admin-form" action="/admin/settings/" method="post">
        <input type="hidden" name="_csrf_token" value="<?= $e(SecurityHelper::csrfToken()) ?>">
        <?php foreach ($fields as $section => $sectionFields): ?>
            <h2><?= $e($section) ?></h2>
            <?php foreach ($sectionFields as $key => $label): ?>
                <?php $fieldValue = (string) ($values[$key] ?? ''); if (str_ends_with($key, '_at')) { $fieldValue = str_replace(' ', 'T', $fieldValue); } ?>
                <label><?= $e($label) ?>
                    <input type="<?= str_ends_with($key, '_at') ? 'datetime-local' : 'text' ?>" name="<?= $e($key) ?>" value="<?= $e($fieldValue) ?>" <?= !$canEdit ? 'readonly' : '' ?>>
                    <?php if (isset($errors[$key])): ?><small><?= $e((string) $errors[$key]) ?></small><?php endif; ?>
                </label>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <h2>Texto institucional</h2>
        <label>Texto breve
            <textarea name="RADIO_ABOUT" rows="4" <?= !$canEdit ? 'readonly' : '' ?>><?= $e((string) ($values['RADIO_ABOUT'] ?? '')) ?></textarea>
            <?php if (isset($errors['RADIO_ABOUT'])): ?><small><?= $e((string) $errors['RADIO_ABOUT']) ?></small><?php endif; ?>
        </label>
        <div class="form-actions"><button class="btn btn-primary" type="submit" <?= !$canEdit ? 'disabled' : '' ?>>Guardar configuración</button><a class="btn btn-soft admin-soft" href="/admin/dashboard/">Cancelar</a></div>
    </form>
</section>
