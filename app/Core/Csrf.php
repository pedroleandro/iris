<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    private const KEY = '_csrf';

    public static function token(): string
    {
        $token = Session::get(self::KEY);

        if (!is_string($token) || $token === '') {
            $token = self::refresh();
        }

        return $token;
    }

    public static function refresh(): string
    {
        $token = bin2hex(random_bytes(32));
        Session::put(self::KEY, $token);

        return $token;
    }

    public static function validate(mixed $token): bool
    {
        $stored = Session::get(self::KEY);

        return is_string($token) && is_string($stored) && hash_equals($stored, $token);
    }
}