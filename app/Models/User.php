<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

final class User extends AbstractModel
{
    protected string $table = 'users';
    protected array $fillable = ['name', 'email', 'password_hash', 'role', 'is_active'];

    public function findActiveByEmail(string $email): ?array
    {
        $row = $this->query(
            'SELECT * FROM users WHERE email = :email AND is_active = 1 LIMIT 1',
            ['email' => mb_strtolower(trim($email))]
        )->fetch();

        return $row ?: null;
    }
}