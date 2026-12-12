<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\IconHelper;
use PHPUnit\Framework\TestCase;

final class IconHelperTest extends TestCase
{
    public function testRendersAllowlistedIconAsDecorativeSvg(): void
    {
        $svg = IconHelper::svg('radio', '', 20, 'test-icon');

        self::assertStringStartsWith('<svg ', $svg);
        self::assertStringContainsString('class="icon test-icon"', $svg);
        self::assertStringContainsString('fill="currentColor"', $svg);
        self::assertStringContainsString('aria-hidden="true"', $svg);
    }

    public function testEscapesAccessibleLabel(): void
    {
        $svg = IconHelper::svg('play', '<Señal>', 24);

        self::assertStringContainsString('role="img"', $svg);
        self::assertStringContainsString('aria-label="&lt;Señal&gt;"', $svg);
    }

    public function testRejectsUnknownIconAndInvalidSize(): void
    {
        self::assertSame('', IconHelper::svg('not-registered'));
        self::assertSame('', IconHelper::svg('radio', '', 8));
        self::assertSame('', IconHelper::svg('radio', '', 100));
    }
}
