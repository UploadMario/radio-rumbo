<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\EnvironmentHelper;
use PHPUnit\Framework\TestCase;

final class EnvironmentHelperTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('APP_TIMEZONE');
        unset($_ENV['APP_TIMEZONE'], $_SERVER['APP_TIMEZONE']);
        putenv('DB_PASSWORD');
        unset($_ENV['DB_PASSWORD'], $_SERVER['DB_PASSWORD']);
        putenv('APP_ENV');
        unset($_ENV['APP_ENV'], $_SERVER['APP_ENV']);
        putenv('DB_DATABASE');
        unset($_ENV['DB_DATABASE'], $_SERVER['DB_DATABASE']);
        putenv('DEMO_EDITORIAL_PREVIEW');
        unset($_ENV['DEMO_EDITORIAL_PREVIEW'], $_SERVER['DEMO_EDITORIAL_PREVIEW']);
    }

    public function testTimezoneUsesAmericaLimaFallback(): void
    {
        self::assertSame('America/Lima', EnvironmentHelper::timezone());
    }

    public function testTimezoneRejectsInvalidValue(): void
    {
        putenv('APP_TIMEZONE=Invalid/Zone');

        self::assertSame('America/Lima', EnvironmentHelper::timezone());
    }

    public function testTimezoneReadsValidValue(): void
    {
        putenv('APP_TIMEZONE=America/Lima');

        self::assertSame('America/Lima', EnvironmentHelper::timezone());
    }

    public function testSecretPreservesWhitespace(): void
    {
        putenv('DB_PASSWORD=  literal password  ');

        self::assertSame('  literal password  ', EnvironmentHelper::secret('DB_PASSWORD'));
    }

    public function testEditorialPreviewRequiresE2eDatabaseAndExplicitFlag(): void
    {
        putenv('APP_ENV=e2e');
        putenv('DB_DATABASE=radio_rumbo_e2e');
        putenv('DEMO_EDITORIAL_PREVIEW=1');

        self::assertTrue(EnvironmentHelper::isEditorialPreviewEnabled());
    }

    public function testEditorialPreviewRemainsDisabledOutsideE2e(): void
    {
        putenv('APP_ENV=local');
        putenv('DB_DATABASE=radio_rumbo_e2e');
        putenv('DEMO_EDITORIAL_PREVIEW=1');

        self::assertFalse(EnvironmentHelper::isEditorialPreviewEnabled());
    }
}
