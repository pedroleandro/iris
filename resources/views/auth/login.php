<div class="brand">
    <img src="/assets/img/logo.png" alt="Senac" class="brand__logo">
    <span class="brand__divider" aria-hidden="true"></span>
    <img src="/assets/img/iris.png" alt="Íris" class="brand__logo">
</div>

<section class="auth">
    <h1 class="auth__title">Acesso da equipe</h1>
    <p class="auth__subtitle">Entre para localizar e entregar os certificados.</p>

    <?php if (!empty($error)): ?>
        <div class="alert alert--error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/login" class="form" novalidate>
        <?= csrf_field() ?>

        <label class="form__field">
            <span>E-mail ou CPF</span>
            <input
                    type="text"
                    name="login"
                    value="<?= e($login ?? '') ?>"
                    autocomplete="username"
                    autocapitalize="none"
                    spellcheck="false"
                    required
                    autofocus
            >
        </label>

        <label class="form__field">
            <span>Senha</span>
            <input type="password" name="password" autocomplete="current-password" required>
        </label>

        <button type="submit" class="btn btn--primary btn--block">Entrar</button>
    </form>
</section>