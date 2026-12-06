<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Helpers\EnvironmentHelper;
use App\Core\View;
use App\Services\NewsService;

final class NewsController
{
    public function __construct()
    {
    }

    /**
     * @param array<string, mixed> $mock
     */
    public function index(array $mock): void
    {
        $newsItems = [];
        $newsLoadMessage = null;
        if (EnvironmentHelper::isEditorialPreviewEnabled()) {
            try {
                $newsItems = (new NewsService())->publishedDemo();
            } catch (\Throwable) {
                $newsLoadMessage = 'La vista previa editorial no está disponible en este momento.';
            }
        }

        View::render('layouts.public', [
            'active' => 'noticias',
            'contentView' => 'news',
            'mock' => $mock,
            'newsItems' => $newsItems,
            'newsLoadMessage' => $newsLoadMessage,
            'pageTitle' => 'Radio Rumbo - Noticias',
        ]);
    }
}
