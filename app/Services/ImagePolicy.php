<?php

declare(strict_types=1);

namespace App\Services;

final readonly class ImagePolicy
{
    public function __construct(
        public string $area,
        public int $maxWidth,
        public int $maxHeight,
        public int $maxPixels,
        public int $minWidth = 1,
        public int $minHeight = 1,
        public int $jpegQuality = 86,
        public int $webpQuality = 84,
    ) {
    }

    public static function banners(): self
    {
        return new self('banners', 4000, 4000, 8_000_000, 320, 120);
    }

    public static function team(): self
    {
        return new self('team', 1024, 1024, 1_000_000);
    }

    public static function news(): self
    {
        return new self('news', 2400, 4000, 5_000_000);
    }
}
