<?php

declare(strict_types=1);

namespace App\Services;

final class ImagePolicy
{
    public function __construct(
        public readonly string $area,
        public readonly int $inputMaxWidth,
        public readonly int $inputMaxHeight,
        public readonly int $maxPixels,
        public readonly int $targetMaxWidth,
        public readonly int $targetMaxHeight,
        public readonly int $minWidth = 1,
        public readonly int $minHeight = 1,
        public readonly int $jpegQuality = 86,
        public readonly int $webpQuality = 84,
        public readonly bool $privateStorage = false,
    ) {
    }

    public static function banners(): self
    {
        return new self('banners', 4000, 4000, 8_000_000, 1920, 4000, 320, 120);
    }

    public static function team(): self
    {
        return new self('team', 4000, 4000, 8_000_000, 512, 512);
    }

    public static function news(): self
    {
        return new self('news', 4000, 4000, 16_000_000, 1280, 4000, 1, 1, 86, 84, true);
    }

    public static function programs(): self
    {
        return new self('programs', 4000, 4000, 8_000_000, 900, 900, 320, 180);
    }
}
