<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class E2eServerRouterTest extends TestCase
{
    private function routerSource(): string
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/scripts/e2e-server-router.php');
        self::assertIsString($source);

        return $source;
    }

    public function testExistingResourcesAreDelegatedToTheBuiltInServer(): void
    {
        $source = $this->routerSource();

        self::assertStringContainsString('return false;', $source);
        $uploadsDirectoryGuard = "str_starts_with(\$normalizedPath, 'uploads/') && "
            . 'is_dir(\$candidate)';
        self::assertStringContainsString($uploadsDirectoryGuard, $source);
        $oldBug = <<<'PHP'
if ($candidate !== false && str_starts_with($candidate, $documentRoot . DIRECTORY_SEPARATOR)) {
    return;
PHP;
        self::assertStringNotContainsString($oldBug, $source);
    }

    public function testMissingAssetsAndExecutableUploadsAreNotServedAsHtml(): void
    {
        $source = $this->routerSource();

        self::assertStringContainsString('pathinfo($normalizedPath, PATHINFO_EXTENSION)', $source);
        self::assertStringContainsString("preg_match('/\\.(?:php[0-9]?|phtml|phar|cgi|pl|py)$/i'", $source);
        self::assertStringContainsString('http_response_code(404);', $source);
    }
}
