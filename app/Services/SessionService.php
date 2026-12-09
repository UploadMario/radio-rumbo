<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\EnvironmentHelper;
use App\Models\Role;
use App\Models\User;

final class SessionService
{
    /** @var array{id:int,name:string,email:string,role:string}|null */
    private ?array $validatedUser = null;
    private bool $hasValidatedUser = false;

    public function __construct(private ?User $users = null)
    {
    }

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        EnvironmentHelper::configureSessionStorage();
        session_name(EnvironmentHelper::isE2e() ? 'RADIO_RUMBO_E2E_SESSION' : 'PHPSESSID');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    /**
     * @param array{id:int,name:string,email:string,role:string} $user
     */
    public function login(array $user): void
    {
        $this->start();
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        $_SESSION['last_activity'] = time();
        $this->validatedUser = null;
        $this->hasValidatedUser = false;
    }

    /**
     * @return array{id:int,name:string,email:string,role:string}|null
     */
    public function user(): ?array
    {
        $this->start();
        if ($this->hasValidatedUser) {
            return $this->validatedUser;
        }

        $this->hasValidatedUser = true;
        $user = $_SESSION['user'] ?? null;

        if (!is_array($user)) {
            return null;
        }

        $lastActivity = $_SESSION['last_activity'] ?? null;
        if (is_int($lastActivity) && self::isExpired($lastActivity, time(), $this->timeoutSeconds())) {
            $this->logout();
            return null;
        }

        if (
            !isset($user['id'], $user['name'], $user['email'], $user['role'])
            || !is_numeric($user['id'])
            || !is_string($user['name'])
            || !is_string($user['email'])
            || !is_string($user['role'])
        ) {
            return null;
        }

        try {
            $current = $this->userRepository()->findActiveById((int) $user['id']);
        } catch (\Throwable) {
            $this->logout();
            return null;
        }

        if ($current === null || !in_array($current['role'], Role::allowed(), true)) {
            $this->logout();
            return null;
        }

        $_SESSION['last_activity'] = time();
        $this->validatedUser = [
            'id' => $current['id'],
            'name' => $current['name'],
            'email' => $current['email'],
            'role' => $current['role'],
        ];

        return $this->validatedUser;
    }

    public function logout(): void
    {
        $this->start();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        $this->validatedUser = null;
        $this->hasValidatedUser = true;
    }

    public function flash(string $key, ?string $message = null): ?string
    {
        $this->start();

        if ($message !== null) {
            $_SESSION['_flash'][$key] = $message;
            return null;
        }

        $value = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);

        return is_string($value) ? $value : null;
    }

    public static function isExpired(int $lastActivity, int $now, int $timeout): bool
    {
        if ($timeout <= 0 || $now < $lastActivity) {
            return false;
        }

        return ($now - $lastActivity) > $timeout;
    }

    public function touchActivity(): void
    {
        $this->start();
        $_SESSION['last_activity'] = time();
    }

    public function timeoutSeconds(): int
    {
        return EnvironmentHelper::int('ADMIN_SESSION_TIMEOUT', 3600, 60);
    }

    private function userRepository(): User
    {
        return $this->users ??= new User();
    }
}
