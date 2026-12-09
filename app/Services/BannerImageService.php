<?php

declare(strict_types=1);

namespace App\Services;

final class BannerImageService
{
    public function __construct(private readonly ?MediaImageService $media = null)
    {
    }

    /** @param array<string, mixed> $file */
    public function store(array $file): string
    {
        return ($this->media ?? new MediaImageService())->store($file, ImagePolicy::banners());
    }
}
