<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Catálogo cerrado de iconos Phosphor distribuidos localmente.
 *
 * Los nombres no provienen de datos administrables: solo las vistas pueden
 * solicitar iconos incluidos en este mapa.
 */
final class IconHelper
{
    /** @var array<string, string> */
    private const ICONS = [
        'archive' => 'archive.svg',
        'arrow-square-out' => 'arrow-square-out.svg',
        'broadcast' => 'broadcast.svg',
        'calendar' => 'calendar-blank.svg',
        'clock' => 'clock.svg',
        'envelope' => 'envelope.svg',
        'facebook' => 'facebook-logo.svg',
        'gear' => 'gear.svg',
        'headphones' => 'headphones.svg',
        'instagram' => 'instagram-logo.svg',
        'list' => 'list.svg',
        'magnifying-glass' => 'magnifying-glass.svg',
        'map-pin' => 'map-pin.svg',
        'megaphone' => 'megaphone.svg',
        'microphone' => 'microphone.svg',
        'newspaper' => 'newspaper.svg',
        'pause' => 'pause.svg',
        'pencil' => 'pencil-simple.svg',
        'phone' => 'phone.svg',
        'plus' => 'plus.svg',
        'play' => 'play.svg',
        'radio' => 'radio.svg',
        'sign-out' => 'sign-out.svg',
        'speaker-high' => 'speaker-high.svg',
        'speaker-slash' => 'speaker-slash.svg',
        'television' => 'television.svg',
        'tiktok' => 'tiktok-logo.svg',
        'users' => 'users.svg',
        'waveform' => 'waveform.svg',
        'x' => 'x.svg',
        'whatsapp' => 'whatsapp-logo.svg',
        'youtube' => 'youtube-logo.svg',
    ];

    public static function svg(string $name, string $label = '', int $size = 20, string $class = ''): string
    {
        $fileName = self::ICONS[$name] ?? null;
        if ($fileName === null || $size < 12 || $size > 96) {
            return '';
        }

        $iconPath = dirname(__DIR__, 2) . '/public/assets/icons/phosphor/' . $fileName;
        $contents = file_get_contents($iconPath);
        if ($contents === false) {
            return '';
        }

        $safeClass = preg_replace('/[^A-Za-z0-9_-]+/', ' ', $class) ?: '';
        $safeLabel = htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $accessibility = $safeLabel === ''
            ? 'aria-hidden="true"'
            : 'role="img" aria-label="' . $safeLabel . '"';
        $attributes = sprintf(
            '<svg class="icon %s" width="%d" height="%d" '
            . 'viewBox="0 0 256 256" fill="currentColor" focusable="false" %s>',
            trim($safeClass),
            $size,
            $size,
            $accessibility
        );

        $svg = preg_replace('/<svg\b[^>]*>/i', $attributes, $contents, 1);

        return is_string($svg) ? trim($svg) : '';
    }
}
