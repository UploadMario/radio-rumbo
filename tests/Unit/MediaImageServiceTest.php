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
}
