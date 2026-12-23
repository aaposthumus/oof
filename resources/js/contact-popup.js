import { mountTurnstile } from './contact-turnstile';

/**
 * The contact form in the holding page's popup: sent with fetch, and the
 * server's answer (the form with its errors, or the thank-you card) takes its
 * place, so the visitor stays on the page. Without JavaScript the form posts
 * normally and "/contact" shows the same popup.
 */
const popup = document.querySelector('[data-popup="contact"]');

if (popup) {
    const FAILED = "Your message didn't go out, sorry. Please try again in a few minutes.";
    const EXPIRED = 'This page has been open for a while. Please reload it and send your note again.';

    const mount = () => {
        const container = popup.querySelector('[data-contact-turnstile]');

        if (container && !popup.hidden) {
            mountTurnstile(container);
        }
    };

    const request = async (url, options = {}) => {
        const response = await fetch(url, { ...options, headers: { 'X-Popup': '1', Accept: 'text/html' } });

        if (!response.ok) {
            throw new Error(String(response.status));
        }

        return document.createRange().createContextualFragment(await response.text());
    };

    const showError = (form, message) => {
        let error = form.querySelector('.contact-form__error');

        if (!error) {
            error = document.createElement('p');
            error.className = 'contact-form__error';
            error.setAttribute('role', 'alert');
            form.querySelector('.contact-field').before(error);
        }

        error.textContent = message;
        error.scrollIntoView({ block: 'nearest' });
    };

    popup.addEventListener('popup:shown', mount);

    popup.addEventListener('submit', async (event) => {
        const form = event.target;
        event.preventDefault();

        const button = form.querySelector('[type="submit"]');

        if (button.disabled) {
            return;
        }

        button.disabled = true;

        try {
            popup.replaceChildren(await request(form.action, { method: 'POST', body: new FormData(form) }));
            mount();

            const next = popup.querySelector('[aria-invalid="true"], .contact-form__error, .contact-sent');
            next?.setAttribute('tabindex', next.getAttribute('tabindex') ?? (next.matches('input, select, textarea') ? '0' : '-1'));
            next?.focus();
        } catch (error) {
            button.disabled = false;
            showError(form, error.message === '419' ? EXPIRED : FAILED);
        }
    });

    // After a sent message, the next opening starts with an empty form.
    popup.closest('dialog').addEventListener('close', async () => {
        if (popup.querySelector('.contact-sent')) {
            popup.replaceChildren(await request(popup.dataset.popupPath));
        }
    });
}
