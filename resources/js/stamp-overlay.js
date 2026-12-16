/**
 * The stamp overlay: the page's one <dialog data-stamp-overlay>, opened by
 * a tile with
 * - data-stamp-open="<template id>": the template's content, at once; or
 * - data-stamp-src="<url>": a short loading state, then the content the
 *   server returns for the X-Stamp-Overlay header (the Stamp Book). Such a
 *   tile is a link to the same address, its own page without JavaScript;
 *   if loading fails, the link is followed.
 * Closes on the close button, Escape (native) or a click on the backdrop.
 *
 * While it is open the page behind it does not scroll at all: the body is
 * fixed in place at its scroll position (with the scrollbar's width as
 * padding, so nothing shifts sideways) and put back exactly on close. Only
 * the panel scrolls, and never hands its scroll on to the page.
 */
const overlay = document.querySelector('[data-stamp-overlay]');

if (overlay) {
    const body = overlay.querySelector('[data-stamp-overlay-body]');
    const panel = overlay.querySelector('.stamp-overlay__panel');
    const loaded = new Map();
    let request = 0;
    let lockedAt = null;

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
        panel.scrollTop = 0;

        if (!overlay.open) {
            overlay.showModal();
        }
    };

    const show = (content) => {
        body.removeAttribute('aria-busy');
        body.replaceChildren(content);
        panel.scrollTop = 0;
    };

    const fragment = (html) => document.createRange().createContextualFragment(html);

    const fetchInto = async (opener) => {
        const url = opener.dataset.stampSrc;
        const current = ++request;

        if (loaded.has(url)) {
            show(fragment(loaded.get(url)));
            open();

            return;
        }

        const loading = document.createElement('p');
        loading.className = 'stamp-sheet__loading';
        loading.textContent = 'Opening the stamp…';
        body.setAttribute('aria-busy', 'true');
        body.replaceChildren(loading);
        open();

        try {
            const response = await fetch(url, { headers: { 'X-Stamp-Overlay': '1', Accept: 'text/html' } });

            if (!response.ok) {
                throw new Error(`Stamp details: ${response.status}`);
            }

            const html = await response.text();
            loaded.set(url, html);

            if (current === request && overlay.open) {
                show(fragment(html));
            }
        } catch {
            if (current === request) {
                window.location.href = opener.href ?? url;
            }
        }
    };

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
    });

    overlay.querySelector('[data-stamp-overlay-close]')?.addEventListener('click', () => overlay.close());

    overlay.addEventListener('click', (event) => {
        if (event.target === overlay) {
            overlay.close();
        }
    });
}
