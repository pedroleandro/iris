<?php $activeTab = 'summary'; ?>

<section class="page-header">
    <h1>Relatórios</h1>
    <p>Acompanhamento das entregas por turma, curso, professor e mesa.</p>
</section>

<?php require dirname(__DIR__) . '/partials/report-tabs.php'; ?>

<form method="get" action="/reports" class="filters filters--report">
    <input type="search" name="class_search" value="<?= e($filters['class_search']) ?>" placeholder="Código, nome da turma ou professor" class="filters__full">

    <select name="table" aria-label="Mesa">
        <option value="">Todas as mesas</option>
        <option value="blue" <?= $filters['table'] === 'blue' ? 'selected' : '' ?>>Mesa Azul</option>
        <option value="orange" <?= $filters['table'] === 'orange' ? 'selected' : '' ?>>Mesa Laranja</option>
        <option value="none" <?= $filters['table'] === 'none' ? 'selected' : '' ?>>Sem mesa</option>
    </select>

    <select name="situation" aria-label="Situação da turma">
        <option value="">Todas as situações</option>
        <option value="pending" <?= $filters['situation'] === 'pending' ? 'selected' : '' ?>>Com pendências</option>
        <option value="complete" <?= $filters['situation'] === 'complete' ? 'selected' : '' ?>>Completas</option>
    </select>

    <select name="course" aria-label="Curso">
        <option value="">Todos os cursos</option>
        <?php foreach ($options['courses'] as $course): ?>
            <option value="<?= e($course) ?>" <?= $filters['course'] === $course ? 'selected' : '' ?>><?= e($course) ?></option>
        <?php endforeach; ?>
    </select>

    <select name="teacher" aria-label="Professor">
        <option value="">Todos os professores</option>
        <?php foreach ($options['teachers'] as $teacher): ?>
            <option value="<?= e($teacher) ?>" <?= $filters['teacher'] === $teacher ? 'selected' : '' ?>><?= e($teacher) ?></option>
        <?php endforeach; ?>
    </select>

    <select name="sort" aria-label="Ordenar por" class="filters__full">
        <option value="code" <?= $filters['sort'] === 'code' ? 'selected' : '' ?>>Ordenar: turma</option>
        <option value="pending" <?= $filters['sort'] === 'pending' ? 'selected' : '' ?>>Ordenar: mais pendentes</option>
        <option value="percent" <?= $filters['sort'] === 'percent' ? 'selected' : '' ?>>Ordenar: menor %</option>
    </select>

    <button type="submit" class="btn btn--primary">Filtrar</button>
    <a href="/reports" class="btn btn--ghost">Limpar</a>
</form>

<section class="progress">
    <div class="progress__header">
        <strong><?= $hasFilters ? 'Turmas filtradas' : 'Geral' ?></strong>
        <span><?= $totals['overall']['percent'] ?>%</span>
    </div>
    <div class="progress__bar"><span style="width: <?= $totals['overall']['percent'] ?>%"></span></div>
    <div class="stats">
        <div class="stats__item"><span><?= $totals['overall']['delivered'] ?></span>Entregues</div>
        <div class="stats__item"><span><?= $totals['overall']['pending'] ?></span>Pendentes</div>
        <div class="stats__item"><span><?= $totals['overall']['total'] ?></span>Total</div>
    </div>
</section>

<?php if (!$hasFilters): ?>
    <section class="totals">
        <?php foreach ($totals['tables'] as $table => $data): ?>
            <a href="<?= e(url_with_query('/reports', ['table' => $table])) ?>" class="totals__item totals__item--<?= e($table) ?>">
                <strong><?= e(table_label($table === 'none' ? null : $table)) ?></strong>
                <span><?= $data['delivered'] ?> de <?= $data['total'] ?> · <?= $data['percent'] ?>%</span>
                <small><?= $data['pending'] ?> pendente(s)</small>
            </a>
        <?php endforeach; ?>
    </section>

    <?php if (count($totals['courses']) > 1): ?>
        <section class="report-block">
            <h2 class="section-title">Por curso</h2>
            <?php foreach ($totals['courses'] as $course => $data): ?>
                <a href="<?= e(url_with_query('/reports', ['course' => $course])) ?>" class="report-row">
                    <span><?= e($course) ?></span>
                    <strong><?= $data['delivered'] ?>/<?= $data['total'] ?> · <?= $data['percent'] ?>%</strong>
                </a>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
<?php endif; ?>

<section class="report-block">
    <h2 class="section-title">Turmas</h2>

    <p class="list-info">
        <?php if ($classes === []): ?>
            <?= $hasFilters ? 'Nenhuma turma encontrada com esses filtros.' : 'Nenhuma turma cadastrada.' ?>
        <?php else: ?>
            <strong><?= count($classes) ?></strong> turma(s)
        <?php endif; ?>
    </p>

    <?php foreach ($classes as $class): ?>
        <a href="<?= e(url_with_query('/reports/students', ['class' => $class['id']])) ?>" class="class-card class-card--<?= e($class['table_color'] ?? 'none') ?> class-card--link">
            <header class="class-card__header">
                <span class="class-card__code"><?= e($class['code']) ?></span>
                <span><?= e(table_label($class['table_color'])) ?></span>
            </header>
            <strong class="class-card__name"><?= e($class['course']) ?></strong>
            <?php if (!empty($class['teacher'])): ?>
                <span class="class-card__teacher">Prof. <?= e($class['teacher']) ?></span>
            <?php endif; ?>
            <div class="progress__bar"><span style="width: <?= $class['percent'] ?>%"></span></div>
            <span class="class-card__stats">
                <strong><?= $class['delivered'] ?> de <?= $class['total'] ?></strong> entregues ·
                <?= $class['pending'] === 0 && $class['total'] > 0 ? '✓ completa' : $class['pending'] . ' pendente(s)' ?>
                · <?= $class['percent'] ?>%
            </span>
        </a>
    <?php endforeach; ?>
</section>