<?php
$activeTab = 'history';
$logs = $pagination['items'];
$queryParams = array_filter($filters, fn ($value) => $value !== null);
$paginationPath = '/reports/history';
$paginationParams = $queryParams;
?>

    <section class="page-header">
        <h1>Histórico de entregas</h1>
        <p>Todas as entregas e entregas desfeitas, da mais recente para a mais antiga.</p>
    </section>

<?php require dirname(__DIR__) . '/partials/report-tabs.php'; ?>

<?php if ($studentName !== null): ?>
    <div class="alert alert--info">
        Histórico de <strong><?= e($studentName) ?></strong> ·
        <a href="/reports/history">ver todos</a>
    </div>
<?php endif; ?>

    <form method="get" action="/reports/history" class="filters filters--report">
        <?php if ($filters['student'] !== null): ?>
            <input type="hidden" name="student" value="<?= (int) $filters['student'] ?>">
        <?php endif; ?>

        <select name="action" aria-label="Ação">
            <option value="">Todas as ações</option>
            <option value="delivered" <?= $filters['action'] === 'delivered' ? 'selected' : '' ?>>Entregas</option>
            <option value="undone" <?= $filters['action'] === 'undone' ? 'selected' : '' ?>>Entregas desfeitas</option>
        </select>

        <input type="search" name="class_search" value="<?= e($filters['class_search']) ?>" placeholder="Turma: código ou nome (ex.: 2026.7.70)" class="filters__full">

        <select name="class" aria-label="Turma">
            <option value="">Todas as turmas</option>
            <?php foreach ($options['classes'] as $class): ?>
                <option value="<?= (int) $class['id'] ?>" <?= $filters['class'] === (int) $class['id'] ? 'selected' : '' ?>><?= e($class['code']) ?> · <?= e($class['name']) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="user" aria-label="Usuário" class="filters__full">
            <option value="">Todos os usuários</option>
            <?php foreach ($options['users'] as $user): ?>
                <option value="<?= (int) $user['id'] ?>" <?= $filters['user'] === (int) $user['id'] ? 'selected' : '' ?>><?= e($user['name']) ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn--primary">Filtrar</button>
        <a href="<?= e(url_with_query('/reports/history.csv', $queryParams)) ?>" class="btn btn--ghost">Exportar CSV</a>
    </form>

    <p class="list-info">
        <?php if ($pagination['total'] === 0): ?>
            Nenhum registro encontrado.
        <?php else: ?>
            <strong><?= $pagination['total'] ?></strong> registro(s) · mostrando <?= $pagination['from'] ?>–<?= $pagination['to'] ?>
        <?php endif; ?>
    </p>

    <ul class="report-list">
        <?php foreach ($logs as $log): ?>
            <li class="report-item report-item--log-<?= e($log['action']) ?>">
            <span class="report-item__header">
                <span class="badge <?= $log['action'] === 'delivered' ? 'badge--success' : 'badge--error' ?>">
                    <?= $log['action'] === 'delivered' ? 'Entregue' : 'Desfeita' ?>
                </span>
                <span class="list-info"><?= e(format_datetime($log['created_at'])) ?></span>
            </span>
                <strong class="report-item__name"><?= e($log['student_name']) ?></strong>
                <span class="list-info"><?= e($log['course']) ?> · Turma <?= e($log['class_code']) ?> · Matrícula <?= e($log['enrollment']) ?></span>
                <span class="list-info">Por <strong><?= e($log['user_name']) ?></strong></span>
            </li>
        <?php endforeach; ?>
    </ul>

<?php require dirname(__DIR__) . '/partials/pagination.php'; ?>