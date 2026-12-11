<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Models\News;
use App\Services\NewsService;
use PDO;
use PHPUnit\Framework\TestCase;

final class NewsServiceTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('pdo_sqlite no está disponible.');
        }

        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec(
            'CREATE TABLE news (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                slug TEXT NOT NULL,
                summary TEXT NOT NULL,
                body TEXT NOT NULL,
                category TEXT NOT NULL,
                status TEXT NOT NULL,
                published_at TEXT NULL,
                image_path TEXT NULL,
                image_alt TEXT NULL,
                created_by INTEGER NULL,
                updated_by INTEGER NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP
            )'
        );
    }

    public function testCreatesValidNews(): void
    {
        $result = $this->service()->create([
            'title' => 'Últimas noticias de Huancayo',
            'summary' => 'Resumen de prueba',
            'body' => 'Contenido de prueba',
            'category' => 'Huancayo',
            'status' => 'published',
        ], 1);

        self::assertTrue($result['ok']);
        self::assertSame('ultimas-noticias-de-huancayo', $result['data']['slug']);
        self::assertSame('', $result['data']['image_path']);
    }

    public function testRejectsNewsWithoutTitle(): void
    {
        $result = $this->service()->create([
            'summary' => 'Resumen de prueba',
            'body' => 'Contenido de prueba',
            'category' => 'Huancayo',
            'status' => 'draft',
        ], 1);

        self::assertFalse($result['ok']);
        self::assertArrayHasKey('title', $result['errors']);
    }

    public function testPublicQueryOnlyReturnsPublishedNews(): void
    {
        $service = $this->service();
        $service->create([
            'title' => 'Publicada',
            'summary' => 'Resumen',
            'body' => 'Contenido',
            'category' => 'Huancayo',
            'status' => 'published',
        ], 1);
        $service->create([
            'title' => 'Borrador',
            'summary' => 'Resumen',
            'body' => 'Contenido',
            'category' => 'Huancayo',
            'status' => 'draft',
        ], 1);

        $published = $service->published();

        self::assertCount(1, $published);
        self::assertSame('published', $published[0]['status']);
    }

    public function testPublicQueryExcludesFuturePublishedNews(): void
    {
        $service = $this->service();
        $result = $service->create([
            'title' => 'Publicación futura',
            'summary' => 'Resumen',
            'body' => 'Contenido',
            'category' => 'Huancayo',
            'status' => 'published',
            'published_at' => date('Y-m-d\\TH:i:s', time() + 86400),
        ], 1);

        self::assertTrue($result['ok']);
        self::assertCount(0, $service->published());
        self::assertNull($service->findPublishedBySlug((string) $result['data']['slug']));
    }

    public function testFindPublishedBySlugReturnsOnlyVisibleArticle(): void
    {
        $service = $this->service();
        $result = $service->create([
            'title' => 'Publicación visible',
            'summary' => 'Resumen',
            'body' => 'Contenido',
            'category' => 'Huancayo',
            'status' => 'published',
        ], 1);

        self::assertTrue($result['ok']);
        $article = $service->findPublishedBySlug((string) $result['data']['slug']);
        self::assertIsArray($article);
        self::assertSame('published', $article['status']);

        $this->pdo->exec("UPDATE news SET status = 'archived' WHERE slug = 'publicacion-visible'");
        self::assertNull($service->findPublishedBySlug('publicacion-visible'));
    }

    public function testUpdateWithoutUploadPreservesExistingImageReference(): void
    {
        $service = $this->service();
        $statement = $this->pdo->prepare(
            'INSERT INTO news
                (title, slug, summary, body, category, status, image_path, image_alt, created_by, updated_by)
             VALUES
                (:title, :slug, :summary, :body, :category, :status, :image_path, :image_alt, :created_by, :updated_by)'
        );
        $statement->execute([
            'title' => 'Noticia con imagen',
            'slug' => 'noticia-con-imagen',
            'summary' => 'Resumen',
            'body' => 'Contenido',
            'category' => 'Huancayo',
            'status' => 'draft',
            'image_path' => '/uploads/news/existing.jpg',
            'image_alt' => 'Imagen de referencia',
            'created_by' => 1,
            'updated_by' => 1,
        ]);
        $id = (int) $this->pdo->lastInsertId();

        $service->update($id, [
            'title' => 'Noticia actualizada',
            'summary' => 'Resumen',
            'body' => 'Contenido',
            'category' => 'Huancayo',
            'status' => 'draft',
            'image_alt' => 'Texto actualizado',
        ], 1);

        $updated = $service->find($id);
        self::assertIsArray($updated);
        self::assertSame('/uploads/news/existing.jpg', $updated['image_path']);
        self::assertSame('Texto actualizado', $updated['image_alt']);
    }

    public function testValidationFailurePreservesExistingImageReferenceForTheForm(): void
    {
        $service = $this->service();
        $this->pdo->exec(
            "INSERT INTO news
                (title, slug, summary, body, category, status, image_path, image_alt, created_by, updated_by)
             VALUES ('Con portada', 'con-portada', 'Resumen', 'Contenido', 'Huancayo', 'draft',
                     'private://news/aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.jpg', 'Portada', 1, 1)"
        );
        $id = (int) $this->pdo->lastInsertId();

        $result = $service->update($id, [
            'title' => 'Con portada',
            'summary' => 'Resumen',
            'body' => 'Contenido',
            'category' => 'Huancayo',
            'status' => 'draft',
            'image_alt' => str_repeat('x', 181),
        ], 1);

        self::assertFalse($result['ok']);
        self::assertArrayHasKey('image_alt', $result['errors']);
        self::assertSame('private://news/aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.jpg', $result['data']['image_path']);
    }

    private function service(): NewsService
    {
        return new NewsService(new News($this->pdo));
    }
}
