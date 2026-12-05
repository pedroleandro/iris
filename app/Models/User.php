<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractModel;

final class User extends AbstractModel
{
    protected string $table = 'users';
    protected array $fillable = ['name', 'email', 'cpf', 'password_hash', 'role', 'is_active'];

    public function findActiveByLogin(string $login): ?array
    {
        if ($login === '') {
            return null;
        }

        $column = str_contains($login, '@') ? 'email' : 'cpf';

        $row = $this->query(
            "SELECT * FROM users WHERE {$column} = :login AND is_active = 1 LIMIT 1",
            ['login' => $login]
        )->fetch();

        return $row ?: null;
    }
}