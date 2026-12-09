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

    /** @param array<string, mixed> $file */
    public function store(array $file, ImagePolicy $policy): string
    {
        $this->assertUpload($file);
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('La imagen debe pesar como máximo 5 MB.');
        }

        return $this->storeFile($tmp, $policy);
    }

    /** Import a trusted local fixture using the same validation and processing pipeline. */
    public function importLocal(string $sourcePath, ImagePolicy $policy): string
    {
        $source = realpath($sourcePath);
        if ($source === false || !is_file($source)) {
            throw new RuntimeException('La imagen de origen no está disponible.');
        }

        return $this->storeFile($source, $policy);
    }

    public function removeIfOwned(string $path, ImagePolicy $policy): bool
    {
        $file = $this->ownedFilePath($path, $policy);
        if ($file === null) {
            return false;
        }

        return is_file($file) && unlink($file);
    }

    /** Resolve a private editorial reference without exposing the storage path. */
    public function resolvePrivateReference(string $reference, ImagePolicy $policy): ?string
    {
        if (!$policy->privateStorage) {
            return null;
        }

        return $this->ownedFilePath($reference, $policy);
    }

    private function storeFile(string $tmp, ImagePolicy $policy): string
    {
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
        $width = is_array($dimensions) ? (int) $dimensions[0] : 0;
        $height = is_array($dimensions) ? (int) $dimensions[1] : 0;
        if (
            $width < $policy->minWidth || $height < $policy->minHeight
            || $width > $policy->inputMaxWidth || $height > $policy->inputMaxHeight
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
        $destination = null;
        try {
            $processed = $this->orient($source, $tmp);
            $target = $this->resize($processed, imagesx($processed), imagesy($processed), $policy);
            $directory = EnvironmentHelper::mediaUploadPath($policy->area);
            if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                throw new RuntimeException('No se pudo preparar el almacenamiento de imágenes.');
            }

            $extension = self::MIME_EXTENSIONS[$mime];
            $name = bin2hex(random_bytes(16)) . '.' . $extension;
            $temporary = $directory . '/.tmp-' . bin2hex(random_bytes(12));
            $destination = $directory . '/' . $name;
            if (!$this->write($target, $temporary, $extension, $policy) || !rename($temporary, $destination)) {
                throw new RuntimeException('No se pudo guardar la imagen.');
            }
            $temporary = null;
            if (!$this->isValidOutput($destination, $extension)) {
                @unlink($destination);
                $destination = null;
                throw new RuntimeException('La imagen procesada no superó la validación final.');
            }

            return EnvironmentHelper::mediaReference($policy->area, $name);
        } finally {
            if ($temporary !== null && is_file($temporary)) {
                @unlink($temporary);
            }
            $this->destroy($target, $processed, $source);
        }
    }

    private function orient(object $source, string $path): object
    {
        if (!function_exists('exif_read_data')) {
            return $source;
        }
        $metadata = @exif_read_data($path);
        $orientation = is_array($metadata) ? (int) ($metadata['Orientation'] ?? 1) : 1;
        if (function_exists('imageflip')) {
            if ($orientation === 2) {
                imageflip($source, IMG_FLIP_HORIZONTAL);
            } elseif ($orientation === 4) {
                imageflip($source, IMG_FLIP_VERTICAL);
            } elseif ($orientation === 5 || $orientation === 7) {
                imageflip($source, IMG_FLIP_HORIZONTAL);
                $orientation = $orientation === 5 ? 8 : 6;
            }
        }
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
        $scale = min(1.0, $policy->targetMaxWidth / $width, $policy->targetMaxHeight / $height);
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
        $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
        imagefilledrectangle($target, 0, 0, $targetWidth, $targetHeight, $transparent);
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

    private function isValidOutput(string $path, string $extension): bool
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $expected = array_search($extension, self::MIME_EXTENSIONS, true);
        $dimensions = getimagesize($path);

        return is_string($mime) && is_string($expected) && $mime === $expected && is_array($dimensions);
    }

    /** @param array<string, mixed> $file */
    private function assertUpload(array $file): void
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('La imagen no pudo cargarse correctamente.');
        }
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

    private function ownedFilePath(string $reference, ImagePolicy $policy): ?string
    {
        $prefix = $policy->privateStorage
            ? 'private://' . $policy->area . '/'
            : EnvironmentHelper::mediaUploadUrl($policy->area);
        if (!str_starts_with($reference, $prefix)) {
            return null;
        }

        $name = substr($reference, strlen($prefix));
        if (!preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp)$/', $name)) {
            return null;
        }

        $root = realpath(EnvironmentHelper::mediaUploadPath($policy->area));
        if ($root === false) {
            return null;
        }
        $file = realpath($root . DIRECTORY_SEPARATOR . $name);
        if ($file === false || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $file;
    }
}
