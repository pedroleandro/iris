<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\LoginAttempt;
use App\Models\User;

final class Auth
{
    public const MAX_ATTEMPTS = 5;
    public const LOCK_MINUTES = 15;
    private const IDLE_SECONDS = 43200;

    private static ?array $user = null;
    private static bool $resolved = false;

    public static function attempt(string $login, string $password, string $ip): bool
    {
        $users = new User();
        $user = $users->findActiveByLogin($login);
        $hash = $user['password_hash'] ?? password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);

        if ($user === null || !password_verify($password, $hash)) {
            (new LoginAttempt())->create(['login' => $login, 'ip_address' => $ip]);

            return false;
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $users->update((int) $user['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }

        (new LoginAttempt())->clear($login, $ip);

        Session::regenerate();
        Session::put('user_id', (int) $user['id']);
        Session::put('last_activity', time());
        Csrf::refresh();

        self::$user = $user;
        self::$resolved = true;

        return true;
    }

    public static function tooManyAttempts(string $login, string $ip): bool
    {
        return (new LoginAttempt())->recentFailures($login, $ip, self::LOCK_MINUTES) >= self::MAX_ATTEMPTS;
    }

    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }

        self::$resolved = true;

        $userId = Session::get('user_id');

        if ($userId === null) {
            return null;
        }

        if (time() - (int) Session::get('last_activity', 0) > self::IDLE_SECONDS) {
            self::logout();

            return null;
        }

        $user = (new User())->find((int) $userId);

        if ($user === null || !(bool) $user['is_active']) {
            self::logout();

            return null;
        }

        Session::put('last_activity', time());
        self::$user = $user;

        return $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? null) === 'admin';
    }

    public static function logout(): void
    {
        Session::invalidate();
        Csrf::refresh();

        self::$user = null;
        self::$resolved = true;
    }
}