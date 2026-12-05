<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\EnvironmentHelper;
use App\Services\ImagePolicy;
use App\Services\MediaImageService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MediaImageServiceTest extends TestCase
{
    public function testPoliciesExposeIndependentMediaContracts(): void
    {
        self::assertSame('banners', ImagePolicy::banners()->area);
        self::assertSame(320, ImagePolicy::banners()->minWidth);
        self::assertSame('team', ImagePolicy::team()->area);
        self::assertSame('news', ImagePolicy::news()->area);
        self::assertGreaterThan(ImagePolicy::team()->maxPixels, ImagePolicy::news()->maxPixels);
        self::assertSame(512, ImagePolicy::team()->targetMaxWidth);
        self::assertSame(1280, ImagePolicy::news()->targetMaxWidth);
        self::assertTrue(ImagePolicy::news()->privateStorage);
    }

    public function testRejectsMissingUploadBeforeTouchingStorage(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('La imagen no pudo cargarse correctamente.');

        (new MediaImageService())->store(['error' => UPLOAD_ERR_NO_FILE], ImagePolicy::team());
    }

    public function testMediaPathsRemainInsideTheConfiguredPublicUploadAreas(): void
    {
        $path = str_replace('\\', '/', EnvironmentHelper::mediaUploadPath('team'));
        self::assertStringEndsWith('/public/uploads/team', $path);
        self::assertSame('/uploads/team/', EnvironmentHelper::mediaUploadUrl('team'));
    }

    public function testPrivateReferencesCannotEscapeTheirStorageArea(): void
    {
        $service = new MediaImageService();
        self::assertNull($service->resolvePrivateReference('private://news/../secret.jpg', ImagePolicy::news()));
        self::assertFalse($service->removeIfOwned('private://news/not-a-generated-name.jpg', ImagePolicy::news()));
        self::assertSame(
            'private://news/aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.jpg',
            EnvironmentHelper::mediaReference('news', 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.jpg')
        );
    }

    public function testLocalImportUsesTheOutputDimensionsAndCleansUpItsGeneratedFile(): void
    {
        if (!function_exists('imagecreatetruecolor')) {
            self::markTestSkipped('GD no está disponible.');
        }

        $sourcePath = tempnam(sys_get_temp_dir(), 'rr-image-');
        self::assertIsString($sourcePath);
        $source = imagecreatetruecolor(1600, 900);
        imagepng($source, $sourcePath);
        imagedestroy($source);
        $previousEnv = getenv('APP_ENV');
        putenv('APP_ENV=e2e');

        $reference = null;
        try {
            $service = new MediaImageService();
            $reference = $service->importLocal($sourcePath, ImagePolicy::team());
            $storedPath = EnvironmentHelper::mediaUploadPath('team') . '/' . basename($reference);
            $dimensions = getimagesize($storedPath);
            self::assertIsArray($dimensions);
            self::assertLessThanOrEqual(512, (int) $dimensions[0]);
            self::assertLessThanOrEqual(512, (int) $dimensions[1]);
            self::assertTrue($service->removeIfOwned($reference, ImagePolicy::team()));
            self::assertFileDoesNotExist($storedPath);
        } finally {
            @unlink($sourcePath);
            if (is_string($previousEnv)) {
                putenv('APP_ENV=' . $previousEnv);
            } else {
                putenv('APP_ENV');
            }
            if (is_string($reference)) {
                (new MediaImageService())->removeIfOwned($reference, ImagePolicy::team());
            }
        }
    }
}
