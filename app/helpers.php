<?php

declare(strict_types=1);

use App\Core\Csrf;

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 302);
    exit;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function only_digits(?string $value): string
{
    return preg_replace('/\D+/', '', $value ?? '') ?? '';
}

function normalize_login(?string $login): string
{
    $login = trim($login ?? '');

    return str_contains($login, '@') ? mb_strtolower($login) : only_digits($login);
}

function is_valid_cpf(string $cpf): bool
{
    $cpf = only_digits($cpf);

    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }

    for ($position = 9; $position < 11; $position++) {
        $sum = 0;

        for ($i = 0; $i < $position; $i++) {
            $sum += (int) $cpf[$i] * (($position + 1) - $i);
        }

        if ((int) $cpf[$position] !== ((10 * $sum) % 11) % 10) {
            return false;
        }
    }

    return true;
}

function mask_cpf(?string $cpf): string
{
    $cpf = only_digits($cpf);

    if (strlen($cpf) !== 11) {
        return '';
    }

    return '***.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-**';
}