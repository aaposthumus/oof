/**
 * The stamp overlay: a tile with data-stamp-open="<template id>" opens the
 * page's one <dialog data-stamp-overlay> with that template's content.
 * Closes on the close button, Escape (native) or a click on the backdrop.
 */
const overlay = document.querySelector('[data-stamp-overlay]');

if (overlay) {
    const body = overlay.querySelector('[data-stamp-overlay-body]');

    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-stamp-open]');

        if (!opener) {
            return;
        }

        const template = document.getElementById(opener.dataset.stampOpen);

        if (!(template instanceof HTMLTemplateElement)) {
            return;
        }

        body.replaceChildren(template.content.cloneNode(true));
        overlay.showModal();
    });

    overlay.querySelector('[data-stamp-overlay-close]')?.addEventListener('click', () => overlay.close());

    overlay.addEventListener('click', (event) => {
        if (event.target === overlay) {
            overlay.close();
        }
    });
}
