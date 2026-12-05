<?php $authUser = \App\Core\Auth::user(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#004a8d">
    <title><?= e($title ?? 'Íris') ?></title>
    <link rel="icon" type="image/png" href="/assets/img/logo.png">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<header class="topbar">
    <img src="/assets/img/logo.png" alt="Senac" class="topbar__logo">
    <div class="topbar__title">
        <strong>Entrega de Certificados</strong>
        <span>Senac Caxias</span>
    </div>

    <?php if ($authUser): ?>
        <form method="post" action="/logout" class="topbar__logout">
            <?= csrf_field() ?>
            <span class="topbar__user"><?= e(explode(' ', $authUser['name'])[0]) ?></span>
            <button type="submit" class="btn btn--ghost">Sair</button>
        </form>
    <?php endif; ?>
</header>

<main class="container">
    <?= $content ?>
</main>
</body>
</html>