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

function table_label(?string $color): string
{
    return match ($color) {
        'blue' => 'Mesa Azul',
        'orange' => 'Mesa Laranja',
        default => 'Sem mesa',
    };
}

function is_current_path(string $path): bool
{
    $current = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';

    return $current === $path;
}

function url_with_query(string $path, array $params): string
{
    $params = array_filter(
        $params,
        fn ($value, $key) => $value !== null && $value !== '' && !($key === 'page' && (int) $value === 1),
        ARRAY_FILTER_USE_BOTH
    );

    return $params === [] ? $path : $path . '?' . http_build_query($params);
}

function normalize_search(string $value): string
{
    $value = transliterator_transliterate('Any-Latin; Latin-ASCII; Upper()', $value) ?: mb_strtoupper($value);

    return trim((string) preg_replace('/\s+/', ' ', $value));
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function format_datetime(?string $value): string
{
    return $value === null ? '' : date('d/m/Y H:i:s', strtotime($value));
}

function csv_safe(mixed $value): string
{
    $value = (string) ($value ?? '');

    return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
}

function is_current_section(string $prefix): bool
{
    $current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

    return $current === $prefix || str_starts_with($current, $prefix . '/');
}