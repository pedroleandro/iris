<?php
$students = $pagination['items'];
$currentPage = $pagination['page'];
$filters = ['table' => $table, 'class' => $classId];
?>

    <section class="page-header">
        <h1>Certificados pendentes</h1>
        <p>Na ordem da pilha: por turma e pelo nº do diário.</p>
    </section>

    <form method="get" action="/pending" class="filters">
        <select name="table" aria-label="Mesa">
            <option value="">Todas as mesas</option>
            <option value="blue" <?= $table === 'blue' ? 'selected' : '' ?>>Mesa Azul</option>
            <option value="orange" <?= $table === 'orange' ? 'selected' : '' ?>>Mesa Laranja</option>
            <option value="none" <?= $table === 'none' ? 'selected' : '' ?>>Sem mesa</option>
        </select>

        <select name="class" aria-label="Turma">
            <option value="">Todas as turmas</option>
            <?php foreach ($classes as $class): ?>
                <option value="<?= (int) $class['id'] ?>" <?= $classId === (int) $class['id'] ? 'selected' : '' ?>>
                    <?= e($class['code']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn--primary">Filtrar</button>
    </form>

    <p class="list-info">
        <?php if ($pagination['total'] === 0): ?>
            Nenhum certificado pendente com esses filtros. 🎉
        <?php else: ?>
            <strong><?= $pagination['total'] ?></strong> pendente(s) · mostrando <?= $pagination['from'] ?>–<?= $pagination['to'] ?>
        <?php endif; ?>
    </p>

<?php if ($students !== []): ?>
    <ul class="pending-list">
        <?php foreach ($students as $student): ?>
            <li class="pending-item pending-item--<?= e($student['table_color'] ?? 'none') ?>">
                <span class="pending-item__position">
                    <?= $student['position'] !== null ? 'nº ' . (int) $student['position'] : '—' ?>
                </span>
                <div class="pending-item__body">
                    <strong><?= e($student['name']) ?></strong>
                    <span class="list-info">
                        <?= e($student['class_code']) ?> · <?= e(table_label($student['table_color'])) ?>
                    </span>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php if ($pagination['pages'] > 1): ?>
    <nav class="pagination" aria-label="Paginação">
        <?php if ($currentPage > 1): ?>
            <a href="<?= e(url_with_query('/pending', [...$filters, 'page' => $currentPage - 1])) ?>" class="pagination__btn">‹ Anterior</a>
        <?php else: ?>
            <span class="pagination__btn is-disabled">‹ Anterior</span>
        <?php endif; ?>

        <span class="pagination__info"><?= $currentPage ?> de <?= $pagination['pages'] ?></span>

        <?php if ($currentPage < $pagination['pages']): ?>
            <a href="<?= e(url_with_query('/pending', [...$filters, 'page' => $currentPage + 1])) ?>" class="pagination__btn">Próxima ›</a>
        <?php else: ?>
            <span class="pagination__btn is-disabled">Próxima ›</span>
        <?php endif; ?>
    </nav>
<?php endif; ?>