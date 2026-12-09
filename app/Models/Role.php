<?php

declare(strict_types=1);

namespace App\Models;

final class Role
{
    public const SUPER_ADMIN = 'Super Admin';
    public const ADMIN = 'Admin';
    public const EDITORIAL = 'Editorial';

    public const PERMISSION_DASHBOARD = 'dashboard.view';
    public const PERMISSION_USERS = 'users.manage';
    public const PERMISSION_SETTINGS = 'settings.manage';
    public const PERMISSION_PROGRAMS = 'programs.manage';
    public const PERMISSION_TEAM = 'team.manage';
    public const PERMISSION_BANNERS = 'banners.manage';
    public const PERMISSION_NOTICES = 'notices.manage';
    public const PERMISSION_NEWS = 'news.manage';

    /**
     * @return list<string>
     */
    public static function allowed(): array
    {
        return [self::SUPER_ADMIN, self::ADMIN, self::EDITORIAL];
    }

    public static function can(string $role, string $permission): bool
    {
        $matrix = [
            self::SUPER_ADMIN => [
                self::PERMISSION_DASHBOARD, self::PERMISSION_USERS, self::PERMISSION_SETTINGS,
                self::PERMISSION_PROGRAMS, self::PERMISSION_TEAM, self::PERMISSION_BANNERS,
                self::PERMISSION_NOTICES, self::PERMISSION_NEWS,
            ],
            self::ADMIN => [
                self::PERMISSION_DASHBOARD, self::PERMISSION_PROGRAMS, self::PERMISSION_TEAM,
                self::PERMISSION_BANNERS, self::PERMISSION_NOTICES,
            ],
            self::EDITORIAL => [self::PERMISSION_DASHBOARD, self::PERMISSION_NEWS],
        ];

        return in_array($permission, $matrix[$role] ?? [], true);
    }
}
