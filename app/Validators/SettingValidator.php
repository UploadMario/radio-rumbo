<?php

declare(strict_types=1);

namespace App\Validators;

use App\Helpers\UrlHelper;

final class SettingValidator
{
    /** @var list<string> */
    public const KEYS = [
        'RADIO_NAME',
        'RADIO_TAGLINE',
        'RADIO_LOCATION',
        'stream_audio_url',
        'live_video_widget_url',
        'facebook_page_url',
        'facebook_page_id',
        'facebook_page_plugin_url',
        'WHATSAPP_CABINA',
        'WHATSAPP_PUBLICIDAD',
        'RADIO_EMAIL',
        'RADIO_ABOUT',
        'campaign_popup_enabled',
        'campaign_popup_id',
        'campaign_popup_image_url',
        'campaign_popup_image_alt',
        'campaign_popup_start_at',
        'campaign_popup_end_at',
    ];

    /**
     * @param array<string, mixed> $input
     * @return array<string, string>
     */
    public function validate(array $input): array
    {
        $errors = [];

        foreach (['RADIO_NAME', 'RADIO_TAGLINE', 'RADIO_LOCATION'] as $key) {
            $value = trim((string) ($input[$key] ?? ''));
            if ($value === '') {
                $errors[$key] = 'Este campo es obligatorio.';
            } elseif (mb_strlen($value) > 160) {
                $errors[$key] = 'No debe superar 160 caracteres.';
            }
        }

        $urlKeys = ['stream_audio_url', 'live_video_widget_url', 'facebook_page_url', 'facebook_page_plugin_url'];
        foreach ($urlKeys as $key) {
            $value = trim((string) ($input[$key] ?? ''));
            if ($value !== '' && UrlHelper::httpsOrEmpty($value) === '') {
                $errors[$key] = 'La URL debe iniciar con https://.';
            }
        }

        $email = trim((string) ($input['RADIO_EMAIL'] ?? ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['RADIO_EMAIL'] = 'El correo institucional no es valido.';
        }

        foreach (['WHATSAPP_CABINA', 'WHATSAPP_PUBLICIDAD'] as $key) {
            $value = trim((string) ($input[$key] ?? ''));
            if ($value !== '' && (!preg_match('/^[0-9 +()-]{6,40}$/', $value))) {
                $errors[$key] = 'El WhatsApp debe tener un formato razonable.';
            }
        }

        if (mb_strlen(trim((string) ($input['RADIO_ABOUT'] ?? ''))) > 600) {
            $errors['RADIO_ABOUT'] = 'El texto institucional no debe superar 600 caracteres.';
        }

        $popupEnabled = (string) ($input['campaign_popup_enabled'] ?? '0');
        if (!in_array($popupEnabled, ['0', '1'], true)) {
            $errors['campaign_popup_enabled'] = 'Selecciona si la campaña está activa.';
        }
        foreach (['campaign_popup_id' => 80, 'campaign_popup_image_alt' => 180] as $key => $max) {
            if (mb_strlen(trim((string) ($input[$key] ?? ''))) > $max) {
                $errors[$key] = "No debe superar {$max} caracteres.";
            }
        }
        $imageUrl = trim((string) ($input['campaign_popup_image_url'] ?? ''));
        if ($imageUrl !== '' && !preg_match('/^\/(?:assets|uploads)\/[^\s?#]+\.(?:png|jpe?g|webp)$/i', $imageUrl)) {
            $errors['campaign_popup_image_url'] = 'Usa una ruta local de imagen PNG, JPG o WebP.';
        }
        foreach (['campaign_popup_start_at', 'campaign_popup_end_at'] as $key) {
            $value = trim((string) ($input[$key] ?? ''));
            if ($value !== '' && strtotime($value) === false) {
                $errors[$key] = 'Indica una fecha y hora válida.';
            }
        }
        $start = trim((string) ($input['campaign_popup_start_at'] ?? ''));
        $end = trim((string) ($input['campaign_popup_end_at'] ?? ''));
        if ($start !== '' && $end !== '' && strtotime($end) <= strtotime($start)) {
            $errors['campaign_popup_end_at'] = 'Debe ser posterior al inicio.';
        }

        return $errors;
    }
}
