<?php

declare(strict_types=1);

namespace App\Helpers;

use DateTimeZone;

final class EnvironmentHelper
{
    public static function string(string $key, string $default = ''): string
    {
        foreach ([getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null] as $value) {
            if (!is_string($value)) {
                continue;
            }

            $value = trim($value);
            if ($value !== '') {
                return $value;
            }
        }

        return $default;
    }

    /**
     * Read a secret without trimming it; whitespace can be part of a password.
     */
    public static function secret(string $key, string $default = ''): string
    {
        foreach ([getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null] as $value) {
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return $default;
    }

    public static function int(string $key, int $default, int $minimum = 0): int
    {
        $value = self::string($key);
        if ($value === '' || !ctype_digit($value)) {
            return $default;
        }

        return max($minimum, (int) $value);
    }

    public static function timezone(): string
    {
        $timezone = self::string('APP_TIMEZONE', 'America/Lima');

        return in_array($timezone, DateTimeZone::listIdentifiers(), true) ? $timezone : 'America/Lima';
    }

    public static function applyTimezone(): void
    {
        date_default_timezone_set(self::timezone());
    }

    public static function isE2e(): bool
    {
        return strtolower(self::string('APP_ENV', 'local')) === 'e2e';
    }

    public static function isEditorialPreviewEnabled(): bool
    {
        return self::isE2e()
            && self::string('DEMO_EDITORIAL_PREVIEW') === '1'
            && self::string('DB_DATABASE') === 'radio_rumbo_e2e';
    }

    public static function storagePath(string $area): string
    {
        $root = dirname(__DIR__, 2) . '/storage';
        if (self::isE2e()) {
            $root .= '/e2e';
        }

        return $root . '/' . trim($area, '/');
    }

    public static function bannerUploadPath(): string
    {
        return self::mediaUploadPath('banners');
    }

    public static function bannerUploadUrl(): string
    {
        return self::mediaUploadUrl('banners');
    }

    public static function mediaUploadPath(string $area): string
    {
        self::assertMediaArea($area);

        if ($area === 'news') {
            return self::storagePath('media/news');
        }

        $relative = self::isE2e() ? '/uploads/e2e/' : '/uploads/';

        return dirname(__DIR__, 2) . '/public' . $relative . $area;
    }

    public static function mediaUploadUrl(string $area): string
    {
        self::assertMediaArea($area);

        if ($area === 'news') {
            throw new \InvalidArgumentException('Las imágenes editoriales no tienen URL pública.');
        }

        return self::isE2e() ? '/uploads/e2e/' . $area . '/' : '/uploads/' . $area . '/';
    }

    public static function mediaReference(string $area, string $name): string
    {
        self::assertMediaArea($area);
        if (!preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp)$/', $name)) {
            throw new \InvalidArgumentException('Nombre de archivo multimedia no válido.');
        }
        if ($area === 'news') {
            return 'private://' . $area . '/' . $name;
        }

        return self::mediaUploadUrl($area) . $name;
    }

    private static function assertMediaArea(string $area): void
    {
        if (!preg_match('/^[a-z0-9-]+$/', $area)) {
            throw new \InvalidArgumentException('Área de almacenamiento no válida.');
        }
    }

    public static function configureSessionStorage(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $path = self::storagePath('sessions');
        if (!is_dir($path)) {
            @mkdir($path, 0775, true);
        }

        if (is_dir($path) && is_writable($path)) {
            ini_set('session.save_path', $path);
        }
    }
}
