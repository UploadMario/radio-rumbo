<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\StringHelper;
use App\Models\Program;
use App\Models\ProgramProfile;
use App\Validators\ProgramValidator;

/**
 * @phpstan-type Upload array{
 *     error?: int,
 *     name?: string,
 *     type?: string,
 *     tmp_name?: string,
 *     size?: int,
 *     full_path?: string
 * }
 */
final class ProgramService
{
    public function __construct(
        private ?Program $program = null,
        private ?ProgramValidator $validator = null,
        private ?ProgramProfile $profiles = null,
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
     * @param Upload|null $upload
     * @return array{ok:bool,errors:array<string,string>,id:int|null,data:array<string,mixed>}
     */
    public function create(array $input, ?array $upload = null): array
    {
        $data = $this->normalize($input);
        $errors = $this->programValidator()->validate($data);

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'id' => null, 'data' => $data];
        }

        if (!$this->profileRepository()->available()) {
            if ($upload !== null && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                return [
                    'ok' => false,
                    'errors' => [
                        'image' => 'La carátula no puede procesarse porque la identidad multimedia no está disponible.',
                    ],
                    'id' => null,
                    'data' => $data,
                ];
            }

            return ['ok' => true, 'errors' => [], 'id' => $this->repository()->create($data), 'data' => $data];
        }

        $profileId = (int) ($data['program_profile_id'] ?? 0);
        if ($profileId > 0 && $this->profileRepository()->find($profileId) === null) {
            return [
                'ok' => false,
                'errors' => ['program_profile_id' => 'La identidad multimedia seleccionada no existe.'],
                'id' => null,
                'data' => $data,
            ];
        }
        $createdProfile = false;
        $stored = null;
        try {
            if ($profileId < 1) {
                $profileId = $this->profileRepository()->create((string) $data['name'], (string) $data['slug']);
                $createdProfile = true;
            }
            $data['program_profile_id'] = $profileId;
            if ($upload !== null && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $stored = $this->mediaService()->store($upload, ImagePolicy::programs());
                $this->profileRepository()->updateMedia(
                    $profileId,
                    $stored,
                    (string) ($data['cover_alt'] ?? $data['name'])
                );
            }
            $id = $this->repository()->create($data);
        } catch (\Throwable $exception) {
            if ($stored !== null) {
                $this->mediaService()->removeIfOwned($stored, ImagePolicy::programs());
            }
            if ($createdProfile) {
                $this->profileRepository()->delete($profileId);
            }
            throw $exception;
        }

        return ['ok' => true, 'errors' => [], 'id' => $id, 'data' => $data];
    }

    /**
     * @param array<string, mixed> $input
     * @param Upload|null $upload
     * @return array{ok:bool,errors:array<string,string>,data:array<string,mixed>}
     */
    public function update(int $id, array $input, ?array $upload = null): array
    {
        $data = $this->normalize($input);
        $errors = $this->programValidator()->validate($data);

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'data' => $data];
        }

        if (!$this->profileRepository()->available()) {
            if ($upload !== null && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                return [
                    'ok' => false,
                    'errors' => [
                        'image' => 'La carátula no puede procesarse porque la identidad multimedia no está disponible.',
                    ],
                    'data' => $data,
                ];
            }

            $this->repository()->update($id, $data);

            return ['ok' => true, 'errors' => [], 'data' => $data];
        }

        $current = $this->repository()->find($id);
        $profileId = (int) ($data['program_profile_id'] ?? ($current['program_profile_id'] ?? 0));
        if ($profileId > 0 && $this->profileRepository()->find($profileId) === null) {
            return [
                'ok' => false,
                'errors' => ['program_profile_id' => 'La identidad multimedia seleccionada no existe.'],
                'data' => $data,
            ];
        }
        $createdProfile = false;
        $stored = null;
        $oldCover = '';
        try {
            if ($profileId < 1) {
                $profileId = $this->profileRepository()->create((string) $data['name'], (string) $data['slug']);
                $createdProfile = true;
            }
            $data['program_profile_id'] = $profileId;
            $oldProfile = $this->profileRepository()->find($profileId);
            $oldCover = is_array($oldProfile) ? (string) ($oldProfile['cover_path'] ?? '') : '';
            if ($upload !== null && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $stored = $this->mediaService()->store($upload, ImagePolicy::programs());
                $this->profileRepository()->updateMedia(
                    $profileId,
                    $stored,
                    (string) ($data['cover_alt'] ?? $data['name'])
                );
            } elseif ((string) ($input['remove_cover'] ?? '') === '1') {
                $this->profileRepository()->updateMedia($profileId, '', '');
            } elseif ($oldCover !== '') {
                $this->profileRepository()->updateMedia(
                    $profileId,
                    $oldCover,
                    (string) ($data['cover_alt'] ?? '')
                );
            }
            $this->repository()->update($id, $data);
        } catch (\Throwable $exception) {
            if ($stored !== null) {
                $this->mediaService()->removeIfOwned($stored, ImagePolicy::programs());
            }
            if ($createdProfile) {
                $this->profileRepository()->delete($profileId);
            }
            throw $exception;
        }

        if (
            $oldCover !== '' && $stored !== null && $oldCover !== $stored
            && $this->profileRepository()->countPrograms($profileId) <= 1
        ) {
            $this->mediaService()->removeIfOwned($oldCover, ImagePolicy::programs());
        }
        if (
            $oldCover !== '' && $stored === null && (string) ($input['remove_cover'] ?? '') === '1'
            && $this->profileRepository()->countPrograms($profileId) <= 1
        ) {
            $this->mediaService()->removeIfOwned($oldCover, ImagePolicy::programs());
        }

        return ['ok' => true, 'errors' => [], 'data' => $data];
    }

    public function mediaAvailable(): bool
    {
        return $this->profileRepository()->available();
    }

    /** @return list<array<string, mixed>> */
    public function profiles(): array
    {
        return $this->profileRepository()->all();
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

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function normalize(array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $slug = trim((string) ($input['slug'] ?? ''));

        return [
            'name' => $name,
            'slug' => $slug !== '' ? StringHelper::slug($slug) : StringHelper::slug($name),
            'description' => trim((string) ($input['description'] ?? '')),
            'host_name' => trim((string) ($input['host_name'] ?? '')),
            'day_of_week' => (string) ($input['day_of_week'] ?? ''),
            'start_time' => substr((string) ($input['start_time'] ?? ''), 0, 5),
            'end_time' => substr((string) ($input['end_time'] ?? ''), 0, 5),
            'category' => trim((string) ($input['category'] ?? '')),
            'is_active' => isset($input['is_active']) && (string) $input['is_active'] === '1' ? 1 : 0,
            'display_order' => max(0, (int) ($input['display_order'] ?? 0)),
            'program_profile_id' => max(0, (int) ($input['program_profile_id'] ?? 0)) ?: null,
            'cover_alt' => trim((string) ($input['cover_alt'] ?? '')),
        ];
    }

    private function repository(): Program
    {
        if (!$this->program instanceof Program) {
            $this->program = new Program();
        }

        return $this->program;
    }

    private function programValidator(): ProgramValidator
    {
        if (!$this->validator instanceof ProgramValidator) {
            $this->validator = new ProgramValidator();
        }

        return $this->validator;
    }

    private function profileRepository(): ProgramProfile
    {
        if (!$this->profiles instanceof ProgramProfile) {
            $this->profiles = new ProgramProfile();
        }

        return $this->profiles;
    }

    private function mediaService(): MediaImageService
    {
        if (!$this->media instanceof MediaImageService) {
            $this->media = new MediaImageService();
        }

        return $this->media;
    }
}
