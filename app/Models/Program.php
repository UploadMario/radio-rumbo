<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Program
{
    private ?bool $profileSchemaAvailable = null;

    public function __construct(private ?PDO $connection = null)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allForAdmin(): array
    {
        $statement = $this->pdo()->query(
            'SELECT ' . $this->selectFields(true) . '
             FROM programs p ' . $this->profileJoin() . '
             ORDER BY CASE day_of_week
                          WHEN "monday" THEN 1 WHEN "tuesday" THEN 2 WHEN "wednesday" THEN 3
                          WHEN "thursday" THEN 4 WHEN "friday" THEN 5 WHEN "saturday" THEN 6
                          WHEN "sunday" THEN 7 ELSE 8
                      END,
                      start_time, display_order, id'
        );

        return $this->rows($statement->fetchAll());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function active(): array
    {
        $statement = $this->pdo()->prepare(
            'SELECT ' . $this->selectFields(false) . '
             FROM programs p ' . $this->profileJoin() . '
             WHERE p.is_active = :active
             ORDER BY CASE day_of_week
                          WHEN "monday" THEN 1 WHEN "tuesday" THEN 2 WHEN "wednesday" THEN 3
                          WHEN "thursday" THEN 4 WHEN "friday" THEN 5 WHEN "saturday" THEN 6
                          WHEN "sunday" THEN 7 ELSE 8
                      END,
                      start_time, display_order, id'
        );
        $statement->execute(['active' => 1]);

        return $this->rows($statement->fetchAll());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $statement = $this->pdo()->prepare(
            'SELECT ' . $this->selectFields(false) . '
             FROM programs p ' . $this->profileJoin() . '
             WHERE p.id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $profileColumn = $this->profileSchemaAvailable() ? ', program_profile_id' : '';
        $profileValue = $this->profileSchemaAvailable() ? ', :program_profile_id' : '';
        $statement = $this->pdo()->prepare(
            'INSERT INTO programs
                (name, slug, description, host_name, day_of_week, start_time,
                 end_time, category, is_active, display_order' . $profileColumn . ')
             VALUES
                (:name, :slug, :description, :host_name, :day_of_week, :start_time,
                 :end_time, :category, :is_active, :display_order' . $profileValue . ')'
        );
        $statement->execute($this->payload($data));

        return (int) $this->pdo()->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): void
    {
        $payload = $this->payload($data);
        $payload['id'] = $id;
        $profileUpdate = $this->profileSchemaAvailable() ? ', program_profile_id = :program_profile_id' : '';

        $statement = $this->pdo()->prepare(
            'UPDATE programs
             SET name = :name,
                 slug = :slug,
                 description = :description,
                 host_name = :host_name,
                 day_of_week = :day_of_week,
                 start_time = :start_time,
                 end_time = :end_time,
                 category = :category,
                 is_active = :is_active,
                 display_order = :display_order' . $profileUpdate . '
             WHERE id = :id'
        );
        $statement->execute($payload);
    }

    public function toggle(int $id): void
    {
        $statement = $this->pdo()->prepare(
            'UPDATE programs SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
    }

    public function archive(int $id): void
    {
        $statement = $this->pdo()->prepare('UPDATE programs SET is_active = 0 WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /**
     * Backward-compatible alias. Program records are never physically deleted
     * through the administrative flow; they are archived by deactivation.
     */
    public function delete(int $id): void
    {
        $this->archive($id);
    }

    public function activeCount(): int
    {
        $statement = $this->pdo()->query('SELECT COUNT(*) AS total FROM programs WHERE is_active = 1');
        $row = $statement->fetch();

        return is_array($row) ? (int) $row['total'] : 0;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function payload(array $data): array
    {
        $payload = [
            'name' => (string) $data['name'],
            'slug' => (string) $data['slug'],
            'description' => (string) $data['description'],
            'host_name' => (string) $data['host_name'],
            'day_of_week' => (string) $data['day_of_week'],
            'start_time' => (string) $data['start_time'],
            'end_time' => (string) $data['end_time'],
            'category' => (string) $data['category'],
            'is_active' => (int) $data['is_active'],
            'display_order' => (int) $data['display_order'],
        ];
        if ($this->profileSchemaAvailable()) {
            $payload['program_profile_id'] = ($data['program_profile_id'] ?? null) !== null
                ? (int) $data['program_profile_id']
                : null;
        }

        return $payload;
    }

    private function profileSchemaAvailable(): bool
    {
        if ($this->profileSchemaAvailable !== null) {
            return $this->profileSchemaAvailable;
        }

        try {
            $statement = $this->pdo()->prepare(
                'SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = :table
                   AND COLUMN_NAME = :column'
            );
            $statement->execute(['table' => 'programs', 'column' => 'program_profile_id']);
            $column = (int) $statement->fetchColumn() === 1;
            $statement->execute(['table' => 'program_profiles', 'column' => 'cover_path']);
            $profile = (int) $statement->fetchColumn() === 1;
            $this->profileSchemaAvailable = $column && $profile;
        } catch (\Throwable) {
            $this->profileSchemaAvailable = false;
        }

        return $this->profileSchemaAvailable;
    }

    private function selectFields(bool $withTimestamps): string
    {
        $fields = 'p.id, p.name, p.slug, p.description, p.host_name, p.day_of_week, p.start_time,
                   p.end_time, p.category, p.is_active, p.display_order';
        if ($withTimestamps) {
            $fields .= ', p.created_at, p.updated_at';
        }
        if ($this->profileSchemaAvailable()) {
            $fields .= ', p.program_profile_id, profile.cover_path, profile.cover_alt';
        }

        return $fields;
    }

    private function profileJoin(): string
    {
        return $this->profileSchemaAvailable()
            ? 'LEFT JOIN program_profiles profile ON profile.id = p.program_profile_id'
            : '';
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
