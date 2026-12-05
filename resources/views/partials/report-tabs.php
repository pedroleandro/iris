<nav class="tabs">
    <a href="/reports" class="tabs__link <?= $activeTab === 'summary' ? 'is-active' : '' ?>">Turmas</a>
    <a href="/reports/students" class="tabs__link <?= $activeTab === 'students' ? 'is-active' : '' ?>">Alunos</a>
    <a href="/reports/history" class="tabs__link <?= $activeTab === 'history' ? 'is-active' : '' ?>">Histórico</a>
</nav>