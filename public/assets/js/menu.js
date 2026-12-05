(() => {
    const menu = document.querySelector('[data-menu]');
    const openButton = document.querySelector('[data-menu-open]');
    const closeButton = document.querySelector('[data-menu-close]');
    const overlay = document.querySelector('[data-menu-overlay]');
    const desktop = window.matchMedia('(min-width: 768px)');

    if (!menu || !openButton) {
        return;
    }

    const isOpen = () => menu.classList.contains('is-open');

    const open = () => {
        menu.classList.add('is-open');
        overlay.classList.add('is-visible');
        document.body.classList.add('menu-open');
        openButton.setAttribute('aria-expanded', 'true');
        closeButton.focus();
    };

    const close = (restoreFocus = true) => {
        if (!isOpen()) {
            return;
        }

        menu.classList.remove('is-open');
        overlay.classList.remove('is-visible');
        document.body.classList.remove('menu-open');
        openButton.setAttribute('aria-expanded', 'false');

        if (restoreFocus) {
            openButton.focus();
        }
    };

    openButton.addEventListener('click', open);
    closeButton.addEventListener('click', () => close());
    overlay.addEventListener('click', () => close());

    menu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => close(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen()) {
            close();
        }
    });

    desktop.addEventListener('change', (event) => {
        if (event.matches) {
            close(false);
        }
    });
})();