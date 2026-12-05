<?php $authUser = \App\Core\Auth::user(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#004a8d">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <title><?= e($title ?? 'Íris') ?></title>
    <link rel="icon" type="image/png" href="/assets/img/iris-icon.png">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<?php if ($authUser): ?>
    <header class="topbar">
        <a href="/" class="topbar__brand" aria-label="Início">
            <img src="/assets/img/logo.png" alt="Senac" class="topbar__logo">
            <span class="topbar__divider" aria-hidden="true"></span>
            <img src="/assets/img/iris.png" alt="Íris" class="topbar__logo">
        </a>

        <form method="post" action="/logout" class="topbar__logout">
            <?= csrf_field() ?>
            <span class="topbar__user"><?= e(explode(' ', $authUser['name'])[0]) ?></span>
            <button type="submit" class="btn btn--ghost">Sair</button>
        </form>
    </header>

    <nav class="nav">
        <a href="/" class="nav__link <?= is_current_path('/') ? 'is-active' : '' ?>">Busca</a>
        <a href="/pending" class="nav__link <?= is_current_path('/pending') ? 'is-active' : '' ?>">Pendentes</a>
        <?php if (($authUser['role'] ?? '') === 'admin'): ?>
            <a href="/classes" class="nav__link <?= is_current_path('/classes') ? 'is-active' : '' ?>">Turmas</a>
            <a href="/imports" class="nav__link <?= str_starts_with(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/imports') ? 'is-active' : '' ?>">Importar</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>

<main class="container">
    <?= $content ?>
</main>

<footer class="footer">
    Desenvolvido por
    <a href="https://www.linkedin.com/in/pedro-leandro-gomes-da-silva-453268288/" target="_blank" rel="noopener noreferrer">
        Pedro Leandro
    </a>
</footer>
</body>
</html>