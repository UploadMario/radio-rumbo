<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\UrlHelper;
use App\Models\TeamMember;
use App\Validators\TeamMemberValidator;

final class TeamService
{
    public function __construct(
        private ?TeamMember $team = null,
        private ?TeamMemberValidator $validator = null,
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
    public function active(): array
    {
        return $this->repository()->active();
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
    public function create(array $input, ?array $upload = null): array
    {
        $data = $this->normalize($input);
        $errors = $this->teamValidator()->validate($data);

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'id' => null, 'data' => $data];
        }

        $stored = null;
        try {
            if ($upload !== null && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $stored = $this->mediaService()->store($upload, ImagePolicy::team());
                $data['photo_path'] = $stored;
            }
            $id = $this->repository()->create($data);
        } catch (\Throwable $exception) {
            if ($stored !== null) {
                $this->mediaService()->removeIfOwned($stored, ImagePolicy::team());
            }
            throw $exception;
        }

        return ['ok' => true, 'errors' => [], 'id' => $id, 'data' => $data];
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $upload
     * @return array{ok:bool,errors:array<string,string>,data:array<string,mixed>}
     */
    public function update(int $id, array $input, ?array $upload = null): array
    {
        $data = $this->normalize($input);
        $current = $this->repository()->find($id);
        if (is_array($current) && (string) ($data['photo_path'] ?? '') === '') {
            $data['photo_path'] = (string) ($current['photo_path'] ?? '');
        }
        $errors = $this->teamValidator()->validate($data);

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'data' => $data];
        }

        if (is_array($current) && (string) ($input['remove_photo'] ?? '') === '1') {
            $data['photo_path'] = '';
        } elseif (is_array($current) && (string) ($data['photo_path'] ?? '') === '') {
            $data['photo_path'] = (string) ($current['photo_path'] ?? '');
        }
        $stored = null;
        try {
            if ($upload !== null && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $stored = $this->mediaService()->store($upload, ImagePolicy::team());
                $data['photo_path'] = $stored;
            }
            $this->repository()->update($id, $data);
        } catch (\Throwable $exception) {
            if ($stored !== null) {
                $this->mediaService()->removeIfOwned($stored, ImagePolicy::team());
            }
            throw $exception;
        }

        if ($stored !== null && is_array($current)) {
            $oldPath = (string) ($current['photo_path'] ?? '');
            if ($oldPath !== '' && $oldPath !== $stored && $this->photoReferencedElsewhere($oldPath, $id) === false) {
                $this->mediaService()->removeIfOwned($oldPath, ImagePolicy::team());
            }
        }
        if (
            $stored === null && is_array($current) && (string) ($current['photo_path'] ?? '') !== ''
            && $data['photo_path'] === '' && !$this->photoReferencedElsewhere((string) $current['photo_path'], $id)
        ) {
            $this->mediaService()->removeIfOwned((string) $current['photo_path'], ImagePolicy::team());
        }

        return ['ok' => true, 'errors' => [], 'data' => $data];
    }

    public function toggle(int $id): void
    {
        $this->repository()->toggle($id);
    }

    public function archive(int $id): void
    {
        $this->repository()->archive($id);
    }

    public function delete(int $id): void
    {
        $this->archive($id);
    }

    public function activeCount(): int
    {
        return $this->repository()->activeCount();
    }

    public function photoReferencedElsewhere(string $photoPath, int $exceptId): bool
    {
        return $this->repository()->countByPhotoPath($photoPath, $exceptId) > 0;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function normalize(array $input): array
    {
        return [
            'name' => trim((string) ($input['name'] ?? '')),
            'role' => trim((string) ($input['role'] ?? '')),
            'program_name' => trim((string) ($input['program_name'] ?? '')),
            'bio' => trim((string) ($input['bio'] ?? '')),
            'photo_path' => trim((string) ($input['photo_path'] ?? '')),
            'facebook_url' => UrlHelper::httpsOrEmpty(trim((string) ($input['facebook_url'] ?? ''))),
            'instagram_url' => UrlHelper::httpsOrEmpty(trim((string) ($input['instagram_url'] ?? ''))),
            'is_active' => isset($input['is_active']) && (string) $input['is_active'] === '1' ? 1 : 0,
            'display_order' => max(0, (int) ($input['display_order'] ?? 0)),
        ];
    }

    private function repository(): TeamMember
    {
        if (!$this->team instanceof TeamMember) {
            $this->team = new TeamMember();
        }

        return $this->team;
    }

    private function teamValidator(): TeamMemberValidator
    {
        if (!$this->validator instanceof TeamMemberValidator) {
            $this->validator = new TeamMemberValidator();
        }

        return $this->validator;
    }

    private function mediaService(): MediaImageService
    {
        if (!$this->media instanceof MediaImageService) {
            $this->media = new MediaImageService();
        }

        return $this->media;
    }
}
