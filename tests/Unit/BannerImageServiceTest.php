<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\BannerImageService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class BannerImageServiceTest extends TestCase
{
    public function testRejectsMissingUpload(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('La imagen no pudo cargarse correctamente.');

        (new BannerImageService())->store(['error' => UPLOAD_ERR_NO_FILE]);
    }

    public function testRejectsUploadThatIsNotARealHttpUpload(): void
    {
        $temporary = tempnam(sys_get_temp_dir(), 'banner-test-');
        self::assertIsString($temporary);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('La imagen debe pesar como máximo 5 MB.');
            (new BannerImageService())->store([
                'error' => UPLOAD_ERR_OK,
                'tmp_name' => $temporary,
                'size' => 128,
            ]);
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }
}
