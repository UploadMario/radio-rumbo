<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\RoleMiddleware;
use App\Models\Role;
use PHPUnit\Framework\TestCase;

final class RoleTest extends TestCase
{
    public function testOnlyAllowedRolesExist(): void
    {
        self::assertSame(
            ['Super Admin', 'Admin', 'Editorial'],
            RoleMiddleware::allowedRoles()
        );
    }

    public function testRoleMiddlewareAcceptsOnlyAllowedRoles(): void
    {
        $middleware = new RoleMiddleware();

        self::assertTrue($middleware->handle('Super Admin'));
        self::assertTrue($middleware->handle('Admin'));
        self::assertTrue($middleware->handle('Editorial'));
        self::assertFalse($middleware->handle('Editor'));
    }

    public function testPermissionMatrixIsDenyByDefault(): void
    {
        self::assertTrue(Role::can(Role::EDITORIAL, Role::PERMISSION_NEWS));
        self::assertFalse(Role::can(Role::EDITORIAL, Role::PERMISSION_BANNERS));
        self::assertTrue(Role::can(Role::ADMIN, Role::PERMISSION_BANNERS));
        self::assertFalse(Role::can(Role::ADMIN, Role::PERMISSION_SETTINGS));
    }
}
