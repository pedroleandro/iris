<section class="page-header">
    <h1>Conferir importação</h1>
    <p>
        <?= $validCount ?> turma(s) e <?= $studentsCount ?> aluno(s) prontos para importar.
        Nada foi gravado ainda.
    </p>
</section>

<?php foreach ($results as $result): ?>
    <?php if (!$result['ok']): ?>
        <article class="class-card class-card--error">
            <header class="class-card__header">
                <span class="class-card__code"><?= e($result['file']) ?></span>
                <span class="badge badge--error">Erro</span>
            </header>
            <p><?= e($result['error']) ?></p>
        </article>
        <?php continue; ?>
    <?php endif; ?>

    <?php $class = $result['data']; ?>
    <article class="class-card">
        <header class="class-card__header">
            <span class="class-card__code"><?= e($class['code']) ?></span>
            <?php if ($result['exists']): ?>
                <span class="badge badge--info">Já existe · será atualizada</span>
            <?php else: ?>
                <span class="badge badge--success">Nova</span>
            <?php endif; ?>
        </header>

        <h2 class="class-card__name"><?= e($class['name']) ?></h2>

        <p class="class-card__teacher">
            <?= e($class['teacher']) ?>
            <?php if ($class['start_date']): ?>
                · <?= e(date('d/m/Y', strtotime($class['start_date']))) ?> a <?= e(date('d/m/Y', strtotime($class['end_date']))) ?>
            <?php endif; ?>
        </p>

        <p class="class-card__stats">
            <strong><?= count($class['students']) ?> alunos</strong>
            · CPF: <?= $result['cpf_count'] ?> de <?= count($class['students']) ?>
            · <span class="list-info"><?= e($result['file']) ?></span>
        </p>

        <?php if ($result['warnings'] !== []): ?>
            <ul class="warnings">
                <?php foreach ($result['warnings'] as $warning): ?>
                    <li><?= e($warning) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <details class="students-list">
            <summary>Ver alunos</summary>
            <ol>
                <?php foreach ($class['students'] as $student): ?>
                    <li>
                        <span class="list-info"><?= e($student['enrollment']) ?></span>
                        <?= e($student['name']) ?>
                        <?php if ($student['cpf']): ?>
                            <span class="list-info">· <?= e(mask_cpf($student['cpf'])) ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </details>
    </article>
<?php endforeach; ?>

<div class="actions">
    <form method="post" action="/imports/cancel">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--ghost btn--block">Cancelar</button>
    </form>

    <?php if ($validCount > 0): ?>
        <form method="post" action="/imports/confirm">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--primary btn--block">
                Importar <?= $validCount ?> turma(s)
            </button>
        </form>
    <?php endif; ?>
</div>