/**
 * The stamp overlay: the page's one <dialog data-stamp-overlay>, opened by
 * a tile with
 * - data-stamp-open="<template id>": the template's content, at once; or
 * - data-stamp-src="<url>": the content the server returns for the
 *   X-Stamp-Overlay header (the Stamp Book); only when that takes longer
 *   than LOADING_AFTER, a loading state first. The card must not change size
 *   while its opening animation runs (that made it jerk), so it opens with
 *   the content in it, and content that comes after a loading state waits
 *   for the animation to end. Such a tile is a link to the same address, its
 *   own page without JavaScript; if loading fails, the link is followed.
 * Closes on the close button, Escape (native) or a click on the backdrop.
 *
 * On the holding page it holds popups instead: [data-popup="name"] panes that
 * stay in the dialog (a half-written message survives closing), shown by
 * data-popup-open="name" (data-popup-anchor="<id>" to start at a section).
 * The pane shown gets a "popup:shown" event.
 *
 * While it is open the page behind it does not scroll at all: the body is
 * fixed in place at its scroll position (with the scrollbar's width as
 * padding, so nothing shifts sideways) and put back exactly on close. Only
 * the panel scrolls, and never hands its scroll on to the page.
 */
const LOADING_AFTER = 300;

const overlay = document.querySelector('[data-stamp-overlay]');

if (overlay) {
    const body = overlay.querySelector('[data-stamp-overlay-body]');
    const panel = overlay.querySelector('.stamp-overlay__panel');
    const loaded = new Map();
    let request = 0;
    let lockedAt = null;
    let opening = 0;

    const lockScroll = () => {
        if (lockedAt !== null) {
            return;
        }

        const root = document.documentElement;
        const scrollbar = window.innerWidth - root.clientWidth;
        lockedAt = { x: window.scrollX, y: window.scrollY };

        root.classList.add('is-scroll-locked');
        Object.assign(document.body.style, {
            position: 'fixed',
            top: `-${lockedAt.y}px`,
            left: '0',
            right: '0',
            paddingRight: scrollbar > 0 ? `${scrollbar}px` : '',
        });
    };

    const unlockScroll = () => {
        if (lockedAt === null) {
            return;
        }

        const { x, y } = lockedAt;
        lockedAt = null;

        document.documentElement.classList.remove('is-scroll-locked');
        Object.assign(document.body.style, { position: '', top: '', left: '', right: '', paddingRight: '' });
        window.scrollTo({ left: x, top: y, behavior: 'instant' });
    };

    const open = () => {
        lockScroll();

        if (!overlay.open) {
            overlay.showModal();
            holdScrollWhileOpening();
        }

        panel.scrollTop = 0;
    };

    /** Resolves when the panel's opening animation is over (at once without one). */
    const opened = () => Promise.allSettled(panel.getAnimations().map((animation) => animation.finished));

    /** Keeps the panel from scrolling until its opening animation is over. */
    const holdScrollWhileOpening = () => {
        const current = ++opening;

        panel.classList.remove('is-opening', 'is-overflowing');
        panel.classList.toggle('is-overflowing', panel.scrollHeight > panel.clientHeight);
        panel.classList.add('is-opening');

        opened().then(() => {
            if (current === opening) {
                panel.classList.remove('is-opening', 'is-overflowing');
            }
        });
    };

    const show = (content) => {
        body.removeAttribute('aria-busy');
        body.replaceChildren(content);
        panel.scrollTop = 0;
    };

    const fragment = (html) => document.createRange().createContextualFragment(html);

    const showLoading = () => {
        const loading = document.createElement('p');
        loading.className = 'stamp-sheet__loading';
        loading.textContent = 'Opening the stamp…';
        body.setAttribute('aria-busy', 'true');
        body.replaceChildren(loading);
        open();
    };

    const load = async (url) => {
        const response = await fetch(url, { headers: { 'X-Stamp-Overlay': '1', Accept: 'text/html' } });

        if (!response.ok) {
            throw new Error(`Stamp details: ${response.status}`);
        }

        const html = await response.text();
        loaded.set(url, html);

        return html;
    };

    const fetchInto = async (opener) => {
        const url = opener.dataset.stampSrc;
        const current = ++request;

        if (loaded.has(url)) {
            show(fragment(loaded.get(url)));
            open();

            return;
        }

        const loadingTimer = setTimeout(() => {
            if (current === request) {
                showLoading();
            }
        }, LOADING_AFTER);

        try {
            const html = await load(url);
            clearTimeout(loadingTimer);

            if (overlay.open) {
                await opened();

                if (current === request && overlay.open) {
                    show(fragment(html));
                }
            } else if (current === request) {
                // Closing raises `request`, so a card the visitor closed stays closed.
                show(fragment(html));
                open();
            }
        } catch {
            clearTimeout(loadingTimer);

            if (current === request) {
                window.location.href = opener.href ?? url;
            }
        }
    };

    const popups = [...body.querySelectorAll(':scope > [data-popup]')];

    const showPopup = (name, anchor) => {
        const popup = popups.find((candidate) => candidate.dataset.popup === name);

        if (!popup) {
            return false;
        }

        for (const candidate of popups) {
            candidate.hidden = candidate !== popup;
        }

        overlay.setAttribute('aria-label', popup.dataset.popupLabel);
        open();

        const section = anchor ? popup.querySelector(`#${CSS.escape(anchor)}`) : null;

        if (section) {
            panel.scrollTop = section.getBoundingClientRect().top - panel.getBoundingClientRect().top;
        }

        popup.dispatchEvent(new CustomEvent('popup:shown', { bubbles: true }));

        return true;
    };

    const isPlainClick = (event) => !(event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0);

    document.addEventListener('click', (event) => {
        const link = event.target.closest('[data-popup-open]');

        if (link && isPlainClick(event) && showPopup(link.dataset.popupOpen, link.dataset.popupAnchor)) {
            event.preventDefault();
        }
    });

    overlay.addEventListener('click', (event) => {
        if (event.target.closest('[data-popup-close]') && isPlainClick(event)) {
            event.preventDefault();
            overlay.close();
        }

        // Opened from the cookie banner, the banner is still there underneath: go back to it.
        if (event.target.closest('[data-cookie-settings]') && document.querySelector('[data-cookie-consent][open]')) {
            overlay.close();
        }
    });

    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-stamp-open], [data-stamp-src]');

        if (!opener || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
            return;
        }

        if (opener.dataset.stampSrc) {
            event.preventDefault();
            fetchInto(opener);

            return;
        }

        const template = document.getElementById(opener.dataset.stampOpen);

        if (!(template instanceof HTMLTemplateElement)) {
            return;
        }

        show(template.content.cloneNode(true));
        open();
    });

    overlay.addEventListener('close', () => {
        request++;
        unlockScroll();

        // Arrived on /contact or /privacy: closed, this is the holding page again.
        if (popups.some((popup) => popup.dataset.popupPath === window.location.pathname)) {
            window.history.replaceState(null, '', '/');
        }
    });

    overlay.addEventListener('click', (event) => {
        if (event.target === overlay) {
            overlay.close();
        }
    });

    // Reopen the popup the server showed as the modal one, once every script has loaded its listeners.
    if (overlay.dataset.popupInitial) {
        queueMicrotask(() => {
            overlay.removeAttribute('open');
            showPopup(overlay.dataset.popupInitial, window.location.hash.slice(1));
        });
    }
}
