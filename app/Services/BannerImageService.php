<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\EnvironmentHelper;
use RuntimeException;

final class BannerImageService
{
    private const MAX_BYTES = 5242880;

    /** @var array<string, string> */
    private const MIME_EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** @param array<string, mixed> $file */
    public function store(array $file): string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('La imagen no pudo cargarse correctamente.');
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmp === '' || !is_uploaded_file($tmp) || $size < 1 || $size > self::MAX_BYTES) {
            throw new RuntimeException('La imagen debe pesar como máximo 5 MB.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!is_string($mime) || !isset(self::MIME_EXTENSIONS[$mime])) {
            throw new RuntimeException('Formato no permitido. Usa JPG, PNG o WebP.');
        }
        $dimensions = getimagesize($tmp);
        $validDimensions = $dimensions !== false
            && $dimensions[0] >= 320
            && $dimensions[1] >= 120
            && $dimensions[0] <= 4000
            && $dimensions[1] <= 4000;
        if (!$validDimensions) {
            throw new RuntimeException('Las dimensiones deben estar entre 320x120 y 4000x4000 píxeles.');
        }
        $directory = EnvironmentHelper::bannerUploadPath();
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('No se pudo preparar el almacenamiento de imágenes.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . self::MIME_EXTENSIONS[$mime];
        if (!move_uploaded_file($tmp, $directory . '/' . $name)) {
            throw new RuntimeException('No se pudo guardar la imagen.');
        }

        return EnvironmentHelper::bannerUploadUrl() . $name;
    }
}
