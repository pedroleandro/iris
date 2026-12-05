<?php
$activeTab = 'students';
$students = $pagination['items'];
$queryParams = array_filter($filters, fn ($value) => $value !== null);
$paginationPath = '/reports/students';
$paginationParams = $queryParams;
?>

    <section class="page-header">
        <h1>Relatório de alunos</h1>
        <p>Quem recebeu, quem não recebeu, quem entregou e quando.</p>
    </section>

<?php require dirname(__DIR__) . '/partials/report-tabs.php'; ?>

    <form method="get" action="/reports/students" class="filters filters--report">
        <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Nome ou matrícula do aluno" class="filters__full">

        <select name="status" aria-label="Situação">
            <option value="">Todas as situações</option>
            <option value="pending" <?= $filters['status'] === 'pending' ? 'selected' : '' ?>>Pendentes</option>
            <option value="delivered" <?= $filters['status'] === 'delivered' ? 'selected' : '' ?>>Entregues</option>
        </select>

        <select name="table" aria-label="Mesa">
            <option value="">Todas as mesas</option>
            <option value="blue" <?= $filters['table'] === 'blue' ? 'selected' : '' ?>>Mesa Azul</option>
            <option value="orange" <?= $filters['table'] === 'orange' ? 'selected' : '' ?>>Mesa Laranja</option>
            <option value="none" <?= $filters['table'] === 'none' ? 'selected' : '' ?>>Sem mesa</option>
        </select>

        <select name="class" aria-label="Turma">
            <option value="">Todas as turmas</option>
            <?php foreach ($options['classes'] as $class): ?>
                <option value="<?= (int) $class['id'] ?>" <?= $filters['class'] === (int) $class['id'] ? 'selected' : '' ?>><?= e($class['code']) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="teacher" aria-label="Professor">
            <option value="">Todos os professores</option>
            <?php foreach ($options['teachers'] as $teacher): ?>
                <option value="<?= e($teacher) ?>" <?= $filters['teacher'] === $teacher ? 'selected' : '' ?>><?= e($teacher) ?></option>
            <?php endforeach; ?>
        </select>

        <?php if (count($options['courses']) > 1): ?>
            <select name="course" aria-label="Curso" class="filters__full">
                <option value="">Todos os cursos</option>
                <?php foreach ($options['courses'] as $course): ?>
                    <option value="<?= e($course) ?>" <?= $filters['course'] === $course ? 'selected' : '' ?>><?= e($course) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>

        <select name="user" aria-label="Entregue por" class="filters__full">
            <option value="">Entregue por qualquer pessoa</option>
            <?php foreach ($options['users'] as $user): ?>
                <option value="<?= (int) $user['id'] ?>" <?= $filters['user'] === (int) $user['id'] ? 'selected' : '' ?>><?= e($user['name']) ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn--primary">Filtrar</button>
        <a href="<?= e(url_with_query('/reports/students.csv', $queryParams)) ?>" class="btn btn--ghost">Exportar CSV</a>
    </form>

<?php if ($classProgress !== null): ?>
    <section class="progress progress--<?= e($classProgress['table_color'] ?? 'none') ?>">
        <div class="progress__header">
            <strong>Turma <?= e($classProgress['code']) ?></strong>
            <span><?= $classProgress['percent'] ?>%</span>
        </div>
        <span class="list-info">
            <?= e($classProgress['course']) ?>
            <?= !empty($classProgress['teacher']) ? '· Prof. ' . e($classProgress['teacher']) : '' ?>
            · <?= e(table_label($classProgress['table_color'])) ?>
        </span>
        <div class="progress__bar"><span style="width: <?= $classProgress['percent'] ?>%"></span></div>
        <span class="list-info">
            <?= $classProgress['delivered'] ?> de <?= $classProgress['total'] ?> entregues · <?= $classProgress['pending'] ?> pendente(s)
        </span>
    </section>
<?php endif; ?>

    <p class="list-info">
        <?php if ($pagination['total'] === 0): ?>
            Nenhum aluno encontrado com esses filtros.
        <?php else: ?>
            <strong><?= $pagination['total'] ?></strong> aluno(s) · mostrando <?= $pagination['from'] ?>–<?= $pagination['to'] ?>
        <?php endif; ?>
    </p>

    <ul class="report-list">
        <?php foreach ($students as $student): ?>
            <li class="report-item report-item--<?= e($student['table_color'] ?? 'none') ?>">
                <strong class="report-item__name"><?= e($student['name']) ?></strong>
                <span class="list-info">
                <?= e($student['course']) ?> · Turma <?= e($student['class_code']) ?>
                    <?= !empty($student['teacher']) ? '· Prof. ' . e($student['teacher']) : '' ?>
            </span>
                <span class="list-info">
                <?= $student['position'] !== null ? 'nº ' . (int) $student['position'] . ' · ' : '' ?>Matrícula <?= e($student['enrollment']) ?>
            </span>

                <?php if ($student['delivered_at'] !== null): ?>
                    <span class="report-item__status report-item__status--delivered">
                    ✓ Entregue por <?= e($student['delivered_by_name'] ?? '—') ?> em <?= e(format_datetime($student['delivered_at'])) ?>
                </span>
                <?php else: ?>
                    <span class="report-item__status report-item__status--pending">Pendente</span>
                <?php endif; ?>

                <?php if ((int) $student['undo_count'] > 0): ?>
                    <a href="<?= e(url_with_query('/reports/history', ['student' => $student['id']])) ?>" class="report-item__history">
                        Ver histórico · <?= (int) $student['undo_count'] ?> entrega(s) desfeita(s)
                    </a>
                <?php elseif ($student['delivered_at'] !== null): ?>
                    <a href="<?= e(url_with_query('/reports/history', ['student' => $student['id']])) ?>" class="report-item__history">Ver histórico</a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>

<?php require dirname(__DIR__) . '/partials/pagination.php'; ?>