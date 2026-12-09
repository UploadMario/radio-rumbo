<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\View;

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
        View::render('layouts.public', [
            'active' => 'noticias',
            'contentView' => 'news',
            'mock' => $mock,
            'newsItems' => [],
            'newsLoadMessage' => null,
            'pageTitle' => 'Radio Rumbo - Noticias',
        ]);
    }
}
