(() => {
    const MIN_LENGTH = 3;
    const DELAY = 300;
    const TOAST_TIME = 6000;
    const STATS_INTERVAL = 30000;
    const STORAGE_KEY = 'iris.table';
    const TABLE_LABELS = { '': 'Todas as mesas', blue: 'Mesa Azul', orange: 'Mesa Laranja' };

    const input = document.getElementById('search');
    const keyboardToggle = document.querySelector('[data-keyboard-toggle]');
    const status = document.querySelector('[data-search-status]');
    const results = document.querySelector('[data-search-results]');
    const similar = document.querySelector('[data-similar]');
    const summaries = document.querySelectorAll('[data-search-summary]');
    const tableButtons = document.querySelectorAll('[data-table]');
    const progress = document.querySelector('[data-stats]');
    const recentList = document.querySelector('[data-recent]');
    const recentEmpty = document.querySelector('[data-recent-empty]');
    const toast = document.querySelector('[data-toast]');
    const toastText = document.querySelector('[data-toast-text]');
    const toastUndo = document.querySelector('[data-toast-undo]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    const storage = {
        get: (key) => {
            try {
                return localStorage.getItem(key) ?? '';
            } catch {
                return '';
            }
        },
        set: (key, value) => {
            try {
                localStorage.setItem(key, value);
            } catch {
            }
        },
    };

    const state = {
        table: ['blue', 'orange'].includes(storage.get(STORAGE_KEY)) ? storage.get(STORAGE_KEY) : '',
        stats: JSON.parse(progress.dataset.stats),
        searchTimer: null,
        searchController: null,
        toastTimer: null,
        toastUndoAction: null,
    };

    const element = (tag, className, text) => {
        const node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        if (text !== undefined && text !== null) {
            node.textContent = text;
        }

        return node;
    };

    const vibrate = (pattern) => {
        if ('vibrate' in navigator) {
            navigator.vibrate(pattern);
        }
    };

    const setStatus = (text) => {
        status.textContent = text;
    };

    const toggleSummary = (visible) => {
        summaries.forEach((node) => {
            node.hidden = !visible;
        });
    };

    const request = async (url, options = {}) => {
        const response = await fetch(url, {
            ...options,
            headers: { Accept: 'application/json', ...(options.headers ?? {}) },
        });

        if (response.redirected || response.status === 401 || response.status === 419) {
            setStatus('Sua sessão expirou. Recarregando...');
            window.location.reload();
            throw new Error('session');
        }

        const data = await response.json().catch(() => ({}));

        return { ok: response.ok, status: response.status, data };
    };

    const post = (url, fields) => {
        const body = new FormData();
        body.append('_token', csrfToken);

        Object.entries(fields).forEach(([key, value]) => body.append(key, value));

        return request(url, { method: 'POST', body });
    };

    const hideToast = () => {
        clearTimeout(state.toastTimer);
        toast.hidden = true;
        state.toastUndoAction = null;
    };

    const showToast = (text, undoAction = null) => {
        clearTimeout(state.toastTimer);

        toastText.textContent = text;
        toastUndo.hidden = undoAction === null;
        state.toastUndoAction = undoAction;
        toast.hidden = false;

        state.toastTimer = setTimeout(hideToast, TOAST_TIME);
    };

    const renderStats = () => {
        const data = state.table ? state.stats.tables[state.table] : state.stats;

        progress.querySelector('[data-stats-title]').textContent = TABLE_LABELS[state.table];
        progress.querySelector('[data-stats-percent]').textContent = `${data.percent}%`;
        progress.querySelector('[data-stats-bar]').style.width = `${data.percent}%`;
        progress.querySelector('[data-stats-delivered]').textContent = data.delivered;
        progress.querySelector('[data-stats-pending]').textContent = data.pending;
        progress.querySelector('[data-stats-total]').textContent = data.total;
        progress.dataset.table = state.table;
    };

    const refreshStats = async () => {
        try {
            const { ok, data } = await request('/api/stats');

            if (ok) {
                state.stats = data;
                renderStats();
            }
        } catch {
        }
    };

    const actionButton = (className, text, onClick) => {
        const button = element('button', className, text);
        button.type = 'button';
        button.addEventListener('click', () => onClick(button));

        return button;
    };

    const renderRecent = (students) => {
        recentList.replaceChildren(...students.map((student) => {
            const item = element('li', `recent__item recent__item--${student.table_color ?? 'none'}`);
            const info = element('div', 'recent__info');

            const teacher = student.teacher ? ` · Prof. ${student.teacher}` : '';
            const by = student.delivered_by ? ` por ${student.delivered_by}` : '';

            info.append(element('strong', 'recent__name', student.name));
            info.append(element('span', 'list-info', `${student.class_name} · Turma ${student.class_code}${teacher}`));
            info.append(element('span', 'recent__delivered', `✓ Entregue${by} às ${student.delivered_at}`));
            item.append(info);

            if (student.can_undo) {
                item.append(actionButton('btn btn--ghost btn--small', 'Desfazer', () => undo(student)));
            }

            return item;
        }));

        recentEmpty.hidden = students.length > 0;
    };

    const refreshRecent = async () => {
        try {
            const { ok, data } = await request('/api/deliveries/recent');

            if (ok) {
                renderRecent(data.results);
            }
        } catch {
        }
    };

    const renderCard = (student) => {
        const color = student.table_color ?? 'none';
        const card = element('article', `result result--${color}`);
        card.dataset.studentId = student.id;

        card.append(element('div', 'result__table', student.table_label));

        const body = element('div', 'result__body');

        if (state.table && student.table_color !== state.table) {
            const warning = student.table_color
                ? `Atenção: este aluno é da ${student.table_label.toUpperCase()}`
                : 'Atenção: a turma deste aluno está sem mesa definida';

            body.append(element('p', 'result__warning', warning));
        }

        body.append(element('h3', 'result__name', student.name));

        if (student.position) {
            body.append(element('p', 'result__pile', `Pilha da turma ${student.class_code}: nº ${student.position} de ${student.class_size}`));
        }

        const teacher = student.teacher ? ` · Prof. ${student.teacher}` : '';
        body.append(element('p', 'result__meta', `${student.class_name} · Turma ${student.class_code}${teacher}`));

        const ids = [`Matrícula ${student.enrollment}`];

        if (student.cpf) {
            ids.push(`CPF ${student.cpf}`);
        }

        body.append(element('p', 'result__meta', ids.join(' · ')));

        const actions = element('div', 'result__actions');

        if (student.delivered) {
            const by = student.delivered_by ? ` por ${student.delivered_by}` : '';
            body.append(element('p', 'result__status result__status--delivered', `✓ Entregue${by} às ${student.delivered_at}`));

            if (student.can_undo) {
                actions.append(actionButton('btn btn--ghost btn--block', 'Desfazer entrega', () => undo(student)));
            }
        } else {
            body.append(element('p', 'result__status result__status--pending', 'Pendente'));
            actions.append(actionButton('btn btn--deliver btn--block', 'Entregar certificado', (button) => deliver(student, button)));
        }

        body.append(actions);
        card.append(body);

        return card;
    };

    const replaceCard = (student) => {
        const current = results.querySelector(`[data-student-id="${student.id}"]`);

        if (current) {
            current.replaceWith(renderCard(student));
        }
    };

    const checkSimilar = (students) => {
        const groups = {};

        students.forEach((student) => {
            const key = student.name.split(' ').slice(0, 2).join(' ');
            groups[key] = (groups[key] ?? 0) + 1;
        });

        const [name, total] = Object.entries(groups).sort((a, b) => b[1] - a[1])[0] ?? [];

        if (total > 1) {
            similar.textContent = `${total} alunos com nome parecido (${name}). Confira a turma e o CPF antes de entregar.`;
            similar.hidden = false;
        } else {
            similar.hidden = true;
        }
    };

    const renderResults = (students) => {
        results.replaceChildren(...students.map(renderCard));
        checkSimilar(students);

        if (students.length === 0) {
            setStatus('Nenhum aluno encontrado.');
            return;
        }

        setStatus(students.length === 1 ? '1 aluno encontrado.' : `${students.length} alunos encontrados.`);
    };

    const resetSearch = () => {
        clearTimeout(state.searchTimer);
        state.searchController?.abort();
        results.replaceChildren();
        similar.hidden = true;
        toggleSummary(true);
        setStatus('Digite pelo menos 3 caracteres.');
    };

    const clearAndFocus = () => {
        input.value = '';
        resetSearch();
        input.focus();
    };

    const search = async (term) => {
        state.searchController?.abort();
        state.searchController = new AbortController();

        setStatus('Buscando...');

        const params = new URLSearchParams({ q: term });

        if (state.table) {
            params.set('table', state.table);
        }

        try {
            const { ok, data } = await request(`/api/search?${params}`, { signal: state.searchController.signal });

            if (ok) {
                renderResults(data.results);
            } else {
                setStatus('Não foi possível buscar. Tente de novo.');
            }
        } catch (error) {
            if (error.name !== 'AbortError' && error.message !== 'session') {
                setStatus('Sem conexão. Verifique a internet e tente de novo.');
            }
        }
    };

    const runSearch = () => {
        clearTimeout(state.searchTimer);

        const term = input.value.trim();

        if (term.length < MIN_LENGTH) {
            resetSearch();
            return;
        }

        toggleSummary(false);
        state.searchTimer = setTimeout(() => search(term), DELAY);
    };

    async function deliver(student, button) {
        button.disabled = true;
        button.textContent = 'Entregando...';

        try {
            const { ok, status: code, data } = await post('/api/deliveries', { student_id: student.id });

            if (ok) {
                vibrate(60);
                replaceCard(data.student);
                showToast(`Entregue: ${data.student.name}`, () => undo(data.student));
                refreshStats();
                refreshRecent();
                setTimeout(clearAndFocus, 900);
                return;
            }

            if (code === 409 && data.student) {
                vibrate([120, 60, 120]);
                replaceCard(data.student);
            }

            setStatus(data.message ?? 'Não foi possível registrar a entrega.');
        } catch (error) {
            if (error.message !== 'session') {
                setStatus('Sem conexão. A entrega NÃO foi registrada. Tente de novo.');
            }
        }

        if (button.isConnected) {
            button.disabled = false;
            button.textContent = 'Entregar certificado';
        }
    }

    async function undo(student) {
        hideToast();

        try {
            const { ok, data } = await post('/api/deliveries/undo', { student_id: student.id });

            if (data.student) {
                replaceCard(data.student);
            }

            if (ok) {
                showToast(`Entrega desfeita: ${data.student.name}`);
                refreshStats();
                refreshRecent();
                return;
            }

            showToast(data.message ?? 'Não foi possível desfazer.');
        } catch (error) {
            if (error.message !== 'session') {
                showToast('Sem conexão. A entrega NÃO foi desfeita.');
            }
        }
    }

    const setTable = (table) => {
        state.table = table;
        storage.set(STORAGE_KEY, table);

        tableButtons.forEach((button) => {
            const active = button.dataset.table === table;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        renderStats();

        if (input.value.trim().length >= MIN_LENGTH) {
            runSearch();
        }
    };

    tableButtons.forEach((button) => {
        button.addEventListener('click', () => setTable(button.dataset.table));
    });

    keyboardToggle.addEventListener('click', () => {
        const numeric = input.inputMode !== 'numeric';

        input.inputMode = numeric ? 'numeric' : 'text';
        keyboardToggle.textContent = numeric ? 'ABC' : '123';
        keyboardToggle.setAttribute('aria-pressed', numeric ? 'true' : 'false');
        keyboardToggle.setAttribute('aria-label', numeric ? 'Usar teclado de letras' : 'Usar teclado numérico');

        input.blur();
        input.focus();
    });

    toastUndo.addEventListener('click', () => state.toastUndoAction?.());

    input.addEventListener('input', runSearch);

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            clearAndFocus();
        }
    });

    setInterval(() => {
        if (document.visibilityState === 'visible') {
            refreshStats();
        }
    }, STATS_INTERVAL);

    setTable(state.table);
    refreshRecent();
})();