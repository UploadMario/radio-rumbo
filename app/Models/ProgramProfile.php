<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Persists the identity shared by one or more schedule emissions.
 *
 * @phpstan-type Profile array{id:int,name:string,slug:string,cover_path:?string,cover_alt:?string}
 */
final class ProgramProfile
{
    public function __construct(private ?PDO $connection = null)
    {
    }

    public function available(): bool
    {
        try {
            $statement = $this->pdo()->query(
                "SELECT COUNT(*) FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'program_profiles'"
            );
            if ((int) $statement->fetchColumn() !== 1) {
                return false;
            }
            $columns = $this->pdo()->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'program_profiles'
                   AND COLUMN_NAME IN ('cover_path', 'cover_alt')"
            );

            return (int) $columns->fetchColumn() === 2;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        if (!$this->available()) {
            return [];
        }

        $rows = $this->pdo()->query(
            'SELECT id, name, slug, cover_path, cover_alt
             FROM program_profiles ORDER BY name, id'
        )->fetchAll();

        return $this->rows($rows);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        if (!$this->available()) {
            return null;
        }

        $statement = $this->pdo()->prepare(
            'SELECT id, name, slug, cover_path, cover_alt
             FROM program_profiles WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function create(string $name, string $slug): int
    {
        $statement = $this->pdo()->prepare(
            'INSERT INTO program_profiles (name, slug) VALUES (:name, :slug)'
        );
        $statement->execute(['name' => $name, 'slug' => $slug]);

        return (int) $this->pdo()->lastInsertId();
    }

    public function updateMedia(int $id, string $coverPath, string $coverAlt): void
    {
        $statement = $this->pdo()->prepare(
            'UPDATE program_profiles SET cover_path = :cover_path, cover_alt = :cover_alt WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'cover_path' => $coverPath !== '' ? $coverPath : null,
            'cover_alt' => $coverAlt !== '' ? $coverAlt : null,
        ]);
    }

    public function countByCoverPath(string $coverPath, ?int $excludeId = null): int
    {
        if (!$this->available() || $coverPath === '') {
            return 0;
        }

        $sql = 'SELECT COUNT(*) FROM program_profiles WHERE cover_path = :cover_path';
        $parameters = ['cover_path' => $coverPath];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $parameters['exclude_id'] = $excludeId;
        }

        $statement = $this->pdo()->prepare($sql);
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    public function countPrograms(int $profileId): int
    {
        if (!$this->available()) {
            return 0;
        }

        $statement = $this->pdo()->prepare('SELECT COUNT(*) FROM programs WHERE program_profile_id = :id');
        $statement->execute(['id' => $profileId]);

        return (int) $statement->fetchColumn();
    }

    public function delete(int $id): void
    {
        if (!$this->available()) {
            return;
        }

        $statement = $this->pdo()->prepare('DELETE FROM program_profiles WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /**
     * @param array<int, mixed> $rows
     * @return list<array<string, mixed>>
     */
    private function rows(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $result[] = $row;
            }
        }

        return $result;
    }

    private function pdo(): PDO
    {
        return $this->connection ?? Database::connection();
    }
}
