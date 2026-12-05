<?php
$classes = $pagination['items'];
$currentPage = $pagination['page'];
?>

    <section class="page-header">
        <h1>Turmas e mesas</h1>
        <p>Toque na cor para definir em qual mesa ficam os certificados da turma.</p>
    </section>

<?php if (!empty($success)): ?>
    <div class="alert alert--success" role="status"><?= e($success) ?></div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert--error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

    <section class="summary">
        <div class="summary__item summary__item--blue"><strong><?= $summary['blue'] ?></strong>Azul</div>
        <div class="summary__item summary__item--orange"><strong><?= $summary['orange'] ?></strong>Laranja</div>
        <div class="summary__item"><strong><?= $summary['none'] ?></strong>Sem mesa</div>
    </section>

    <nav class="tabs">
        <a href="/classes" class="tabs__link <?= $filter === null ? 'is-active' : '' ?>">Todas</a>
        <a href="/classes?filter=pending" class="tabs__link <?= $filter === 'pending' ? 'is-active' : '' ?>">
            Sem mesa (<?= $summary['none'] ?>)
        </a>
    </nav>

<?php if ($classes === []): ?>
    <section class="empty">
        <p>
            <?= $filter === 'pending'
                ? 'Todas as turmas já estão com mesa definida. 🎉'
                : 'Nenhuma turma cadastrada ainda. Importe os PDFs das turmas.' ?>
        </p>
    </section>
<?php else: ?>
    <p class="list-info">
        Mostrando <?= $pagination['from'] ?>–<?= $pagination['to'] ?> de <?= $pagination['total'] ?> turmas
    </p>
<?php endif; ?>

<?php foreach ($classes as $class): ?>
    <?php $color = $class['table_color']; ?>
    <article id="class-<?= (int) $class['id'] ?>" class="class-card class-card--<?= e($color ?? 'none') ?>">
        <header class="class-card__header">
            <span class="class-card__code"><?= e($class['code']) ?></span>
            <span class="class-card__count"><?= (int) $class['students_count'] ?> alunos</span>
        </header>

        <h2 class="class-card__name"><?= e($class['name']) ?></h2>

        <?php if (!empty($class['teacher'])): ?>
            <p class="class-card__teacher"><?= e($class['teacher']) ?></p>
        <?php endif; ?>

        <form method="post" action="/classes/table" class="class-card__actions">
            <?= csrf_field() ?>
            <input type="hidden" name="class_id" value="<?= (int) $class['id'] ?>">
            <input type="hidden" name="filter" value="<?= e($filter) ?>">
            <input type="hidden" name="page" value="<?= $currentPage ?>">

            <button
                type="submit"
                name="table_color"
                value="blue"
                class="table-btn table-btn--blue <?= $color === 'blue' ? 'is-selected' : '' ?>"
                aria-pressed="<?= $color === 'blue' ? 'true' : 'false' ?>"
            >Azul</button>

            <button
                type="submit"
                name="table_color"
                value="orange"
                class="table-btn table-btn--orange <?= $color === 'orange' ? 'is-selected' : '' ?>"
                aria-pressed="<?= $color === 'orange' ? 'true' : 'false' ?>"
            >Laranja</button>

            <?php if ($color !== null): ?>
                <button type="submit" name="table_color" value="" class="table-btn table-btn--clear">Limpar</button>
            <?php endif; ?>
        </form>
    </article>
<?php endforeach; ?>

<?php if ($pagination['pages'] > 1): ?>
    <nav class="pagination" aria-label="Paginação">
        <?php if ($currentPage > 1): ?>
            <a href="<?= e(url_with_query('/classes', ['filter' => $filter, 'page' => $currentPage - 1])) ?>" class="pagination__btn">‹ Anterior</a>
        <?php else: ?>
            <span class="pagination__btn is-disabled">‹ Anterior</span>
        <?php endif; ?>

        <span class="pagination__info"><?= $currentPage ?> de <?= $pagination['pages'] ?></span>

        <?php if ($currentPage < $pagination['pages']): ?>
            <a href="<?= e(url_with_query('/classes', ['filter' => $filter, 'page' => $currentPage + 1])) ?>" class="pagination__btn">Próxima ›</a>
        <?php else: ?>
            <span class="pagination__btn is-disabled">Próxima ›</span>
        <?php endif; ?>
    </nav>
<?php endif; ?>