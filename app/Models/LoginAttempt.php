<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

final class LoginAttempt extends AbstractModel
{
    protected string $table = 'login_attempts';
    protected array $fillable = ['login', 'ip_address'];

    public function recentFailures(string $login, string $ip, int $minutes): int
    {
        return (int) $this->query(
            'SELECT COUNT(*) FROM login_attempts
             WHERE login = :login AND ip_address = :ip
               AND attempted_at >= NOW() - INTERVAL :minutes MINUTE',
            ['login' => $login, 'ip' => $ip, 'minutes' => $minutes]
        )->fetchColumn();
    }

    public function clear(string $login, string $ip): void
    {
        $this->query(
            'DELETE FROM login_attempts WHERE login = :login AND ip_address = :ip',
            ['login' => $login, 'ip' => $ip]
        );
    }
}