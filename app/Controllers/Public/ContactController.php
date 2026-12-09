<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\View;

final class ContactController
{
    /**
     * @param array<string, mixed> $mock
     */
    public function index(array $mock): void
    {
        View::render('layouts.public', [
            'active' => 'publicidad-contacto',
            'contentView' => 'advertising-contact',
            'mock' => $mock,
            'pageTitle' => 'Radio Rumbo - Publicidad y Contacto',
        ]);
    }
}
