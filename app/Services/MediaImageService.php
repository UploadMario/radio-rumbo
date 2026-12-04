<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\EnvironmentHelper;
use RuntimeException;

final class MediaImageService
{
    private const MAX_BYTES = 5242880;

    /** @var array<string, string> */
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * @param array<string, mixed> $file
     */
    public function store(array $file, ImagePolicy $policy): string
    {
        $this->assertUpload($file);

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('La imagen debe pesar como máximo 5 MB.');
        }
        $size = filesize($tmp);
        if ($size === false || $size < 1 || $size > self::MAX_BYTES) {
            throw new RuntimeException('La imagen debe pesar como máximo 5 MB.');
        }

        if (!function_exists('finfo_open') || !function_exists('getimagesize')) {
            throw new RuntimeException('El servidor no puede validar imágenes en este momento.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!is_string($mime) || !isset(self::MIME_EXTENSIONS[$mime])) {
            throw new RuntimeException('Formato no permitido. Usa JPG, PNG o WebP.');
        }

        if ($mime === 'image/webp' && (!function_exists('imagecreatefromwebp') || !function_exists('imagewebp'))) {
            throw new RuntimeException('WebP no está disponible en este servidor.');
        }

        $dimensions = getimagesize($tmp);
        $width = is_array($dimensions) ? $dimensions[0] : 0;
        $height = is_array($dimensions) ? $dimensions[1] : 0;
        if (
            $width < $policy->minWidth || $height < $policy->minHeight
            || $width > $policy->maxWidth || $height > $policy->maxHeight
            || $width * $height > $policy->maxPixels
        ) {
            throw new RuntimeException('Las dimensiones de la imagen no son compatibles con este contenido.');
        }

        if (!function_exists('imagecreatefromstring')) {
            throw new RuntimeException('El servidor no tiene GD disponible para procesar imágenes.');
        }

        $contents = file_get_contents($tmp);
        if (!is_string($contents) || $contents === '') {
            throw new RuntimeException('No se pudo leer la imagen cargada.');
        }

        $source = @imagecreatefromstring($contents);
        if (!is_object($source)) {
            throw new RuntimeException('La imagen está dañada o no es compatible.');
        }

        $processed = $source;
        $target = $source;
        $temporary = null;
        try {
            $processed = $this->orient($source, $tmp);
            $processedWidth = imagesx($processed);
            $processedHeight = imagesy($processed);
            $target = $this->resize($processed, $processedWidth, $processedHeight, $policy);
            $directory = EnvironmentHelper::mediaUploadPath($policy->area);
            if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                throw new RuntimeException('No se pudo preparar el almacenamiento de imágenes.');
            }

            $extension = self::MIME_EXTENSIONS[$mime];
            $name = bin2hex(random_bytes(16)) . '.' . $extension;
            $temporary = $directory . '/.tmp-' . bin2hex(random_bytes(12));
            $written = $this->write($target, $temporary, $extension, $policy);
            if (!$written || !rename($temporary, $directory . '/' . $name)) {
                throw new RuntimeException('No se pudo guardar la imagen.');
            }

            return EnvironmentHelper::mediaUploadUrl($policy->area) . $name;
        } finally {
            if ($temporary !== null && is_file($temporary)) {
                @unlink($temporary);
            }
            $this->destroy($target, $processed, $source);
        }
    }

    public function removeIfOwned(string $path, ImagePolicy $policy): bool
    {
        $prefix = EnvironmentHelper::mediaUploadUrl($policy->area);
        if (!str_starts_with($path, $prefix)) {
            return false;
        }

        $name = basename($path);
        if (!preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp)$/', $name)) {
            return false;
        }

        $root = realpath(EnvironmentHelper::mediaUploadPath($policy->area));
        $file = realpath(EnvironmentHelper::mediaUploadPath($policy->area) . '/' . $name);
        if ($root === false || $file === false || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
            return false;
        }

        return is_file($file) && unlink($file);
    }

    /** @param array<string, mixed> $file */
    private function assertUpload(array $file): void
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('La imagen no pudo cargarse correctamente.');
        }
    }

    private function orient(object $source, string $path): object
    {
        if (!function_exists('exif_read_data')) {
            return $source;
        }

        $metadata = @exif_read_data($path);
        $orientation = is_array($metadata) ? (int) ($metadata['Orientation'] ?? 1) : 1;
        if (function_exists('imagerotate')) {
            $angle = match ($orientation) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };
            if ($angle !== 0) {
                $rotated = imagerotate($source, $angle, 0);
                if (is_object($rotated)) {
                    return $rotated;
                }
            }
        }

        return $source;
    }

    private function resize(object $source, int $width, int $height, ImagePolicy $policy): object
    {
        $scale = min(1.0, $policy->maxWidth / $width, $policy->maxHeight / $height);
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        if ($targetWidth === $width && $targetHeight === $height) {
            return $source;
        }

        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        if (!is_object($target)) {
            throw new RuntimeException('No se pudo preparar la imagen procesada.');
        }
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        return $target;
    }

    private function write(object $image, string $path, string $extension, ImagePolicy $policy): bool
    {
        return match ($extension) {
            'jpg' => imagejpeg($image, $path, $policy->jpegQuality),
            'png' => imagepng($image, $path, 6),
            'webp' => imagewebp($image, $path, $policy->webpQuality),
            default => false,
        };
    }

    private function destroy(object ...$images): void
    {
        $destroyed = [];
        foreach ($images as $image) {
            $id = spl_object_id($image);
            if (!isset($destroyed[$id]) && function_exists('imagedestroy')) {
                imagedestroy($image);
                $destroyed[$id] = true;
            }
        }
    }
}
