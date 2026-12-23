/**
 * Contact form: Cloudflare Turnstile, rendered explicitly in "interaction-only"
 * mode. The page shows its own "Protected by Cloudflare Turnstile" badge; when
 * Cloudflare needs the visitor to interact, its widget appears in the same spot
 * and the badge hides until the interaction is done.
 *
 * The token goes into the form as "cf-turnstile-response", which the server checks.
 *
 * The contact page loads Cloudflare's script itself. In the holding page's
 * popup the script (data-script) is only loaded once the form is shown.
 */
let pending = null;
let widgetId = null;

function renderTurnstile() {
    const container = pending;
    const widget = container?.querySelector('[data-contact-turnstile-widget]');

    if (!widget || widget.dataset.rendered) {
        return;
    }

    widget.dataset.rendered = 'true';

    // The popup swaps the form for the server's answer; the old form's widget goes with it.
    if (widgetId !== null) {
        window.turnstile.remove(widgetId);
    }

    widgetId = window.turnstile.render(widget, {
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

export function mountTurnstile(container) {
    pending = container;

    if (window.turnstile) {
        renderTurnstile();

        return;
    }

    window.oofTurnstileReady = renderTurnstile;

    if (container.dataset.script && !document.querySelector(`script[src="${container.dataset.script}"]`)) {
        const script = document.createElement('script');
        script.src = container.dataset.script;
        script.async = true;
        document.head.append(script);
    }
}

const pageContainer = document.querySelector('[data-contact-turnstile]:not([data-script])');

if (pageContainer) {
    mountTurnstile(pageContainer);
}
