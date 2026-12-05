<?php if ($pagination['pages'] > 1): ?>
    <nav class="pagination" aria-label="Paginação">
        <?php if ($pagination['page'] > 1): ?>
            <a href="<?= e(url_with_query($paginationPath, [...$paginationParams, 'page' => $pagination['page'] - 1])) ?>" class="pagination__btn">‹ Anterior</a>
        <?php else: ?>
            <span class="pagination__btn is-disabled">‹ Anterior</span>
        <?php endif; ?>

        <span class="pagination__info"><?= $pagination['page'] ?> de <?= $pagination['pages'] ?></span>

        <?php if ($pagination['page'] < $pagination['pages']): ?>
            <a href="<?= e(url_with_query($paginationPath, [...$paginationParams, 'page' => $pagination['page'] + 1])) ?>" class="pagination__btn">Próxima ›</a>
        <?php else: ?>
            <span class="pagination__btn is-disabled">Próxima ›</span>
        <?php endif; ?>
    </nav>
<?php endif; ?>