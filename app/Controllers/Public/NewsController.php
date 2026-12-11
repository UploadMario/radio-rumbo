<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Core\View;
use App\Services\ImagePolicy;
use App\Services\MediaImageService;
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
        try {
            $newsItems = (new NewsService())->published();
        } catch (\Throwable) {
            $newsLoadMessage = 'Las noticias no están disponibles en este momento.';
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

    /**
     * @param array<string, mixed> $mock
     */
    public function show(array $mock, string $slug): void
    {
        $item = null;
        try {
            $item = (new NewsService())->findPublishedBySlug($slug);
        } catch (\Throwable) {
            http_response_code(404);
        }

        if ($item === null) {
            http_response_code(404);
        }

        View::render('layouts.public', [
            'active' => 'noticias',
            'contentView' => 'news-detail',
            'mock' => $mock,
            'newsItem' => $item,
            'pageTitle' => is_array($item)
                ? 'Radio Rumbo - ' . (string) $item['title']
                : 'Radio Rumbo - Noticia no encontrada',
        ]);
    }

    public function media(int $id): void
    {
        $item = null;
        try {
            $item = (new NewsService())->find($id);
        } catch (\Throwable) {
            http_response_code(404);
        }

        if (
            !is_array($item)
            || (string) ($item['status'] ?? '') !== 'published'
            || (string) ($item['published_at'] ?? '') === ''
            || strtotime((string) $item['published_at']) > time()
        ) {
            http_response_code(404);
            return;
        }

        $reference = (string) ($item['image_path'] ?? '');
        $file = (new MediaImageService())->resolvePrivateReference($reference, ImagePolicy::news());
        if ($file === null || !is_file($file)) {
            http_response_code(404);
            return;
        }

        $mime = function_exists('finfo_open')
            ? (new \finfo(FILEINFO_MIME_TYPE))->file($file)
            : false;
        if (!is_string($mime) || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            http_response_code(404);
            return;
        }

        $size = filesize($file);
        if ($size === false) {
            http_response_code(404);
            return;
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . $size);
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($file);
    }
}
