<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Models\Banner;
use App\Services\BannerService;
use PDO;
use PHPUnit\Framework\TestCase;

final class BannerServiceTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('pdo_sqlite no esta disponible.');
        }

        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec(
            'CREATE TABLE banners (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT, subtitle TEXT, image_path TEXT, link_url TEXT, position TEXT, status TEXT,
                start_at TEXT NULL, end_at TEXT NULL, display_order INTEGER
            )'
        );
    }

    public function testListsActiveBannersOnly(): void
    {
        $service = new BannerService(new Banner($this->pdo));
        $service->create([
            'title' => 'Activo',
            'image_path' => '/uploads/e2e/banners/aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.webp',
            'position' => 'home_middle',
            'status' => 'active',
        ]);
        $service->create(['title' => 'Borrador', 'position' => 'home_middle', 'status' => 'draft']);

        self::assertCount(1, $service->active());
    }

    public function testDetectsSharedImageReferencesWithoutCountingCurrentBanner(): void
    {
        $service = new BannerService(new Banner($this->pdo));
        $firstResult = $service->create([
            'title' => 'Primero',
            'image_path' => '/uploads/e2e/banners/aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.webp',
            'position' => 'home_middle',
            'status' => 'active',
        ]);
        $first = (int) ($firstResult['id'] ?? 0);
        self::assertGreaterThan(0, $first);

        $sharedPath = '/uploads/e2e/banners/aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.webp';
        self::assertFalse($service->imageReferencedElsewhere($sharedPath, $first));

        $service->create([
            'title' => 'Segundo',
            'image_path' => $sharedPath,
            'position' => 'home_middle',
            'status' => 'active',
        ]);

        self::assertTrue($service->imageReferencedElsewhere($sharedPath, $first));
        self::assertFalse($service->imageReferencedElsewhere('/uploads/e2e/banners/other.png', $first));
    }
}
