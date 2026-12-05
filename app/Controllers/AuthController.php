<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;

final class AuthController
{
    public function showLogin(): void
    {
        View::render('auth/login', [
            'title' => 'Entrar · Íris',
            'error' => Session::pull('error'),
            'login' => Session::pull('old_login', ''),
        ]);
    }

    public function login(): void
    {
        $rawLogin = trim((string) ($_POST['login'] ?? ''));
        $login = normalize_login($rawLogin);
        $password = (string) ($_POST['password'] ?? '');
        $ip = client_ip();

        Session::flash('old_login', $rawLogin);

        if ($login === '' || $password === '') {
            Session::flash('error', 'Informe o e-mail ou CPF e a senha.');
            redirect('/login');
        }

        if (Auth::tooManyAttempts($login, $ip)) {
            Session::flash('error', 'Muitas tentativas. Aguarde ' . Auth::LOCK_MINUTES . ' minutos e tente de novo.');
            redirect('/login');
        }

        if (!Auth::attempt($login, $password, $ip)) {
            Session::flash('error', 'Dados de acesso inválidos.');
            redirect('/login');
        }

        Session::pull('old_login');
        redirect('/');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/login');
    }
}