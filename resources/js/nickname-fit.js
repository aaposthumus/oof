/**
 * Fits every nickname ([data-nickname], the x-nickname component) on its one
 * line: a name wider than its space gets a smaller font, never below
 * SMALLEST. Past that, and without JavaScript, CSS ends it in an ellipsis.
 * A name that fits keeps the size the stylesheet gives it.
 */
const SMALLEST = 10;

const overflows = (name) => name.scrollWidth > name.clientWidth;

const fit = (name) => {
    name.style.fontSize = '';
    // Only a scroll container reports its overflow reliably while measuring.
    name.style.overflowX = 'hidden';

    if (name.clientWidth > 0 && overflows(name)) {
        const style = getComputedStyle(name);
        const full = parseFloat(style.fontSize);
        const padding = parseFloat(style.paddingLeft) + parseFloat(style.paddingRight);
        const smallest = Math.min(SMALLEST, full);
        let size = Math.max(smallest, Math.floor((full * (name.clientWidth - padding) * 10) / (name.scrollWidth - padding)) / 10);

        name.style.fontSize = `${size}px`;

        while (size > smallest && overflows(name)) {
            size = Math.max(smallest, size - 0.5);
            name.style.fontSize = `${size}px`;
        }
    }

    name.style.overflowX = '';
};

const queued = new Set();

const queue = (name) => {
    if (queued.size === 0) {
        requestAnimationFrame(() => {
            queued.forEach(fit);
            queued.clear();
        });
    }

    queued.add(name);
};

// Sizes change with the window, and when a closed overlay or picker opens.
const resizes = new ResizeObserver((entries) => {
    entries.forEach(({ target }) => {
        const names = target.matches('[data-nickname]') ? [target] : target.querySelectorAll(':scope > [data-nickname]');

        names.forEach(queue);
    });
});

const watch = (root) => {
    const names = [...root.querySelectorAll('[data-nickname]')];

    if (root.matches('[data-nickname]')) {
        names.push(root);
    }

    names.forEach((name) => {
        resizes.observe(name);
        resizes.observe(name.parentElement);
        queue(name);
    });
};

watch(document.body);

// Overlay content is added after the page has loaded.
new MutationObserver((mutations) => {
    mutations.forEach(({ addedNodes }) => {
        addedNodes.forEach((node) => node instanceof Element && watch(node));
    });
}).observe(document.body, { childList: true, subtree: true });

// A late web font changes every width.
document.fonts.addEventListener('loadingdone', () => document.querySelectorAll('[data-nickname]').forEach(queue));
document.fonts.ready.then(() => document.querySelectorAll('[data-nickname]').forEach(queue));
