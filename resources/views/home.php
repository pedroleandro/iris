<section class="my-table">
    <span class="my-table__label">Minha mesa</span>
    <div class="segmented" role="group" aria-label="Minha mesa">
        <button type="button" class="segmented__btn" data-table="">Todas</button>
        <button type="button" class="segmented__btn segmented__btn--blue" data-table="blue">Azul</button>
        <button type="button" class="segmented__btn segmented__btn--orange" data-table="orange">Laranja</button>
    </div>
</section>

<section class="search">
    <label for="search" class="search__label">Buscar aluno</label>
    <div class="search__field">
        <input
                type="search"
                id="search"
                class="search__input"
                placeholder="Nome, CPF ou matrícula"
                autocomplete="off"
                autocorrect="off"
                autocapitalize="none"
                spellcheck="false"
                enterkeyhint="search"
                inputmode="text"
                maxlength="60"
                autofocus
        >
        <button type="button" class="search__keyboard" data-keyboard-toggle aria-pressed="false" aria-label="Usar teclado numérico">123</button>
    </div>
    <p class="search__hint" data-search-status>Digite pelo menos 3 caracteres.</p>
</section>

<div class="alert alert--warning" data-similar hidden></div>

<section class="results" data-search-results aria-live="polite"></section>

<section class="progress" data-search-summary data-stats="<?= e(json_encode($stats)) ?>">
    <div class="progress__header">
        <strong data-stats-title>Todas as mesas</strong>
        <span data-stats-percent><?= $stats['percent'] ?>%</span>
    </div>
    <div class="progress__bar"><span data-stats-bar style="width: <?= $stats['percent'] ?>%"></span></div>
    <div class="stats">
        <div class="stats__item"><span data-stats-delivered><?= $stats['delivered'] ?></span>Entregues</div>
        <div class="stats__item"><span data-stats-pending><?= $stats['pending'] ?></span>Pendentes</div>
        <div class="stats__item"><span data-stats-total><?= $stats['total'] ?></span>Total</div>
    </div>
</section>

<?php if ($stats['tables']['none']['total'] > 0): ?>
    <p class="alert alert--warning" data-search-summary>
        <?= $stats['tables']['none']['total'] ?> aluno(s) em turmas sem mesa definida.
    </p>
<?php endif; ?>

<section class="recent" data-search-summary>
    <h2 class="section-title">Suas últimas entregas</h2>
    <ul class="recent__list" data-recent></ul>
    <p class="list-info" data-recent-empty>Nenhuma entrega ainda.</p>
</section>

<div class="toast" data-toast role="status" hidden>
    <span class="toast__text" data-toast-text></span>
    <button type="button" class="toast__action" data-toast-undo>Desfazer</button>
</div>

<script src="/assets/js/search.js" defer></script>