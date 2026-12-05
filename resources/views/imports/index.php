<section class="page-header">
    <h1>Importar turmas</h1>
    <p>Envie os PDFs do diário de classe. Você confere tudo antes de gravar.</p>
</section>

<?php if (!empty($error)): ?>
    <div class="alert alert--error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="/imports" enctype="multipart/form-data" class="upload">
    <?= csrf_field() ?>

    <label class="upload__area">
        <input type="file" name="pdfs[]" accept="application/pdf,.pdf" multiple required class="upload__input">
        <span class="upload__icon" aria-hidden="true">📄</span>
        <strong>Toque para escolher os PDFs</strong>
        <span class="upload__hint">Pode selecionar vários de uma vez (até 30).</span>
        <span class="upload__files" data-files></span>
    </label>

    <button type="submit" class="btn btn--primary btn--block">Ler arquivos</button>
</form>

<p class="list-info">
    Os arquivos não ficam salvos no servidor: o sistema só lê os dados das turmas e dos alunos.
    Se uma turma já existir, ela é atualizada sem duplicar alunos e sem perder as entregas já feitas.
</p>

<script>
    document.querySelector('.upload__input').addEventListener('change', (event) => {
        const total = event.target.files.length;
        document.querySelector('[data-files]').textContent =
            total === 0 ? '' : `${total} arquivo${total > 1 ? 's' : ''} selecionado${total > 1 ? 's' : ''}`;
    });
</script>