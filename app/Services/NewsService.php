<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\StringHelper;
use App\Models\News;
use App\Validators\NewsValidator;

final class NewsService
{
    public function __construct(
        private ?News $news = null,
        private ?NewsValidator $validator = null,
        private ?AuditLogService $audit = null,
        private ?MediaImageService $media = null
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allForAdmin(): array
    {
        return $this->repository()->allForAdmin();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function published(): array
    {
        return $this->repository()->published();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPublishedBySlug(string $slug): ?array
    {
        return $this->repository()->findPublishedBySlug($slug);
    }

    /** @return list<array<string, mixed>> */
    public function publishedDemo(): array
    {
        return $this->repository()->publishedDemo();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        return $this->repository()->find($id);
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $upload
     * @return array{ok:bool,errors:array<string,string>,id:int|null,data:array<string,mixed>}
     */
    public function create(array $input, int $userId, ?array $upload = null): array
    {
        $data = $this->normalize($input, $userId);
        $errors = $this->newsValidator()->validate($data);

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'id' => null, 'data' => $data];
        }

        $stored = null;
        try {
            if ($upload !== null && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $stored = $this->mediaService()->store($upload, ImagePolicy::news());
                $data['image_path'] = $stored;
            }
            $id = $this->repository()->create($data);
        } catch (\Throwable $exception) {
            if ($stored !== null) {
                $this->mediaService()->removeIfOwned($stored, ImagePolicy::news());
            }
            throw $exception;
        }
        $this->audit()->record($userId, 'news.create', 'news', $id, ['status' => $data['status']]);

        return ['ok' => true, 'errors' => [], 'id' => $id, 'data' => $data];
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $upload
     * @return array{ok:bool,errors:array<string,string>,data:array<string,mixed>}
     */
    public function update(int $id, array $input, int $userId, ?array $upload = null): array
    {
        $data = $this->normalize($input, $userId);
        $current = $this->repository()->find($id);
        if (is_array($current)) {
            $data['image_path'] = (string) ($current['image_path'] ?? '');
            $data['image_alt'] = trim((string) ($input['image_alt'] ?? ($current['image_alt'] ?? '')));
        }
        $errors = $this->newsValidator()->validate($data);

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'data' => $data];
        }
        $stored = null;
        try {
            if ($upload !== null && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $stored = $this->mediaService()->store($upload, ImagePolicy::news());
                $data['image_path'] = $stored;
            } elseif ((string) ($input['remove_image'] ?? '') === '1') {
                $data['image_path'] = '';
            }
            $this->repository()->update($id, $data);
        } catch (\Throwable $exception) {
            if ($stored !== null) {
                $this->mediaService()->removeIfOwned($stored, ImagePolicy::news());
            }
            throw $exception;
        }
        if ($stored !== null && is_array($current)) {
            $oldPath = (string) ($current['image_path'] ?? '');
            if ($oldPath !== '' && $oldPath !== $stored && !$this->imageReferencedElsewhere($oldPath, $id)) {
                $this->mediaService()->removeIfOwned($oldPath, ImagePolicy::news());
            }
        }
        if (
            $stored === null && is_array($current) && (string) ($current['image_path'] ?? '') !== ''
            && $data['image_path'] === '' && !$this->imageReferencedElsewhere((string) $current['image_path'], $id)
        ) {
            $this->mediaService()->removeIfOwned((string) $current['image_path'], ImagePolicy::news());
        }
        $this->audit()->record($userId, 'news.update', 'news', $id, ['status' => $data['status']]);

        return ['ok' => true, 'errors' => [], 'data' => $data];
    }

    public function archive(int $id, int $userId): void
    {
        $this->repository()->archive($id, $userId);
        $this->audit()->record($userId, 'news.archive', 'news', $id);
    }

    /**
     * @return array{total:int,published:int,draft:int}
     */
    public function counts(): array
    {
        return $this->repository()->counts();
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function normalize(array $input, int $userId): array
    {
        $status = (string) ($input['status'] ?? NewsValidator::STATUS_DRAFT);
        $title = trim((string) ($input['title'] ?? ''));
        $slug = trim((string) ($input['slug'] ?? ''));
        $publishedAt = str_replace('T', ' ', trim((string) ($input['published_at'] ?? '')));

        return [
            'title' => $title,
            'slug' => $slug !== '' ? StringHelper::slug($slug) : StringHelper::slug($title),
            'summary' => trim((string) ($input['summary'] ?? '')),
            'body' => trim((string) ($input['body'] ?? '')),
            'category' => trim((string) ($input['category'] ?? '')),
            'status' => $status,
            'published_at' => $status === NewsValidator::STATUS_PUBLISHED
                ? ($publishedAt !== '' ? $publishedAt : date('Y-m-d H:i:s'))
                : null,
            // Las referencias editoriales solo pueden ser generadas por MediaImageService.
            'image_path' => '',
            'image_alt' => trim((string) ($input['image_alt'] ?? '')),
            'user_id' => $userId,
        ];
    }

    private function repository(): News
    {
        if (!$this->news instanceof News) {
            $this->news = new News();
        }

        return $this->news;
    }

    private function newsValidator(): NewsValidator
    {
        if (!$this->validator instanceof NewsValidator) {
            $this->validator = new NewsValidator();
        }

        return $this->validator;
    }

    private function audit(): AuditLogService
    {
        if (!$this->audit instanceof AuditLogService) {
            $this->audit = new AuditLogService();
        }

        return $this->audit;
    }

    private function imageReferencedElsewhere(string $path, int $exceptId): bool
    {
        return $this->repository()->countByImagePath($path, $exceptId) > 0;
    }

    private function mediaService(): MediaImageService
    {
        if (!$this->media instanceof MediaImageService) {
            $this->media = new MediaImageService();
        }

        return $this->media;
    }
}
