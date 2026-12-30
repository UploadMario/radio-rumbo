<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class MediaFieldTest extends TestCase
{
    public function testRendersAccessibleMultipartFieldAndCurrentPreview(): void
    {
        $e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $mediaArea = 'news';
        $mediaInputId = 'news-image';
        $mediaInputName = 'image';
        $mediaLabel = 'Imagen de portada';
        $mediaHelpId = 'news-image-help';
        $mediaHelp = 'JPG, PNG o WebP';
        $mediaPreviewUrl = '/uploads/e2e/news/' . str_repeat('a', 32) . '.png';
        $mediaPreviewAlt = 'Portada';
        $mediaCurrentLabel = 'Imagen actual';
        $mediaRemoveName = 'remove_image';
        $mediaRemoveLabel = 'Retirar portada';
        $mediaError = 'Formato no permitido';

        ob_start();
        require dirname(__DIR__, 2) . '/resources/views/admin/partials/media-field.php';
        $html = (string) ob_get_clean();

        self::assertStringContainsString('name="image"', $html);
        self::assertStringContainsString('aria-describedby="news-image-help news-image-error"', $html);
        self::assertStringContainsString('src="/uploads/e2e/news/' . str_repeat('a', 32) . '.png"', $html);
        self::assertStringContainsString('name="remove_image"', $html);
        self::assertStringContainsString('role="alert"', $html);
    }

    public function testRejectsInternalOrTraversalPreviewPaths(): void
    {
        $e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $mediaArea = 'team';
        $mediaInputId = 'team-image';
        $mediaPreviewUrl = '/assets/../storage/private/avatar.png';

        ob_start();
        require dirname(__DIR__, 2) . '/resources/views/admin/partials/media-field.php';
        $html = (string) ob_get_clean();

        self::assertStringNotContainsString('storage/private', $html);
        self::assertStringNotContainsString('<img', $html);
    }
}
