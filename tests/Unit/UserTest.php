<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use PDO;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    public function testFindActiveByIdReturnsCurrentRole(): void
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('PDO SQLite no está disponible en este entorno.');
        }

        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY, name TEXT NOT NULL)');
        $pdo->exec(
            'CREATE TABLE users (id INTEGER PRIMARY KEY, role_id INTEGER, name TEXT, email TEXT, '
            . 'password_hash TEXT, status TEXT)'
        );
        $pdo->exec("INSERT INTO roles VALUES (1, 'Editorial')");
        $pdo->exec(
            "INSERT INTO users VALUES (7, 1, 'Redacción E2E', 'editorial@example.invalid', 'hash', 'active')"
        );

        $user = (new User($pdo))->findActiveById(7);

        self::assertNotNull($user);
        self::assertSame('Editorial', $user['role']);
        self::assertNull((new User($pdo))->findActiveById(99));

        $pdo->exec("UPDATE users SET status = 'archived' WHERE id = 7");
        self::assertNull((new User($pdo))->findActiveById(7));
    }
}
