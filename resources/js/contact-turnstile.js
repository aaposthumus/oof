/**
 * Contact form: Cloudflare Turnstile, rendered explicitly in "interaction-only"
 * mode. The page shows its own "Protected by Cloudflare Turnstile" badge; when
 * Cloudflare needs the visitor to interact, its widget appears in the same spot
 * and the badge hides until the interaction is done.
 *
 * The token goes into the form as "cf-turnstile-response", which the server checks.
 */
const container = document.querySelector('[data-contact-turnstile]');

function renderTurnstile() {
    const widget = container.querySelector('[data-contact-turnstile-widget]');

    if (widget.dataset.rendered) {
        return;
    }

    widget.dataset.rendered = 'true';

    window.turnstile.render(widget, {
        sitekey: container.dataset.sitekey,
        appearance: 'interaction-only',
        theme: 'light',
        'response-field-name': 'cf-turnstile-response',
        'before-interactive-callback': () => container.classList.add('is-interactive'),
        'after-interactive-callback': () => container.classList.remove('is-interactive'),
        'error-callback': () => {
            container.classList.remove('is-interactive');
        },
    });
}

if (container) {
    if (window.turnstile) {
        renderTurnstile();
    } else {
        window.oofTurnstileReady = renderTurnstile;
    }
}
