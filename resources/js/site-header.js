/**
 * Site header behaviour: the History dropdown on desktop and the
 * full-screen menu panel on mobile.
 */
export function initSiteHeader(header) {
    const history = header.querySelector('[data-history]');
    const historyToggle = header.querySelector('[data-history-toggle]');
    const historyMenu = header.querySelector('[data-history-menu]');
    const panelToggle = header.querySelector('[data-panel-toggle]');
    const panel = header.querySelector('[data-panel]');
    const desktop = window.matchMedia('(width >= 80rem)');

    const historyLinks = () => [...historyMenu.querySelectorAll('a')];
    const isHistoryOpen = () => historyToggle.getAttribute('aria-expanded') === 'true';
    const isPanelOpen = () => panelToggle.getAttribute('aria-expanded') === 'true';

    function setHistoryOpen(open, { focusToggle = false } = {}) {
        historyToggle.setAttribute('aria-expanded', String(open));
        historyMenu.hidden = !open;

        if (!open && focusToggle) {
            historyToggle.focus();
        }
    }

    function setPanelOpen(open, { focusToggle = false } = {}) {
        panelToggle.setAttribute('aria-expanded', String(open));
        panelToggle.textContent = open ? 'Close' : 'Menu';
        panel.hidden = !open;
        header.classList.toggle('is-open', open);
        document.documentElement.style.overflow = open ? 'hidden' : '';

        if (!open && focusToggle) {
            panelToggle.focus();
        }
    }

    historyToggle.addEventListener('click', () => setHistoryOpen(!isHistoryOpen()));

    historyToggle.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setHistoryOpen(true);
            historyLinks()[0]?.focus();
        }
    });

    historyMenu.addEventListener('keydown', (event) => {
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') {
            return;
        }

        event.preventDefault();
        const links = historyLinks();
        const step = event.key === 'ArrowDown' ? 1 : -1;
        const index = links.indexOf(document.activeElement);
        links[(index + step + links.length) % links.length].focus();
    });

    history.addEventListener('focusout', (event) => {
        if (isHistoryOpen() && !history.contains(event.relatedTarget)) {
            setHistoryOpen(false);
        }
    });

    document.addEventListener('click', (event) => {
        if (isHistoryOpen() && !history.contains(event.target)) {
            setHistoryOpen(false);
        }
    });

    panelToggle.addEventListener('click', () => setPanelOpen(!isPanelOpen()));

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        if (isHistoryOpen()) {
            setHistoryOpen(false, { focusToggle: history.contains(document.activeElement) });
        }

        if (isPanelOpen()) {
            setPanelOpen(false, { focusToggle: true });
        }
    });

    desktop.addEventListener('change', (event) => {
        if (event.matches && isPanelOpen()) {
            setPanelOpen(false);
        }

        if (!event.matches && isHistoryOpen()) {
            setHistoryOpen(false);
        }
    });
}

const header = document.querySelector('[data-site-header]');

if (header) {
    initSiteHeader(header);
}
