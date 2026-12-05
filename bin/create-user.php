<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Env;
use App\Models\User;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

Env::load(dirname(__DIR__) . '/.env');

function ask(string $label, bool $hidden = false): string
{
    echo $label;

    if ($hidden) {
        shell_exec('stty -echo');
    }

    $value = trim((string) fgets(STDIN));

    if ($hidden) {
        shell_exec('stty echo');
        echo PHP_EOL;
    }

    return $value;
}

function fail(string $message): never
{
    fwrite(STDERR, "Erro: {$message}" . PHP_EOL);
    exit(1);
}

$name = ask('Nome: ');
$email = mb_strtolower(ask('E-mail: '));
$cpf = only_digits(ask('CPF (Enter para pular): '));
$password = ask('Senha (mín. 8 caracteres): ', true);
$confirmation = ask('Confirme a senha: ', true);
$role = ask('Perfil [admin/operator] (padrão operator): ') ?: 'operator';

if ($name === '') {
    fail('informe o nome.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail('e-mail inválido.');
}

if ($cpf !== '' && !is_valid_cpf($cpf)) {
    fail('CPF inválido.');
}

if (mb_strlen($password) < 8) {
    fail('a senha precisa ter pelo menos 8 caracteres.');
}

if ($password !== $confirmation) {
    fail('as senhas não conferem.');
}

if (!in_array($role, ['admin', 'operator'], true)) {
    fail('perfil deve ser admin ou operator.');
}

$users = new User();

if ($users->findBy('email', $email) !== null) {
    fail('já existe um usuário com esse e-mail.');
}

if ($cpf !== '' && $users->findBy('cpf', $cpf) !== null) {
    fail('já existe um usuário com esse CPF.');
}

$id = $users->create([
    'name' => $name,
    'email' => $email,
    'cpf' => $cpf !== '' ? $cpf : null,
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    'role' => $role,
]);

$cpfLabel = $cpf !== '' ? ' CPF ' . mask_cpf($cpf) : '';

echo "Usuário #{$id} criado: {$name} <{$email}>{$cpfLabel} ({$role})" . PHP_EOL;