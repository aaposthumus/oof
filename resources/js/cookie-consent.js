/**
 * Cookie consent and Google Analytics (GA4, Consent Mode v2 in its basic
 * form): the Google tag is not requested at all until the visitor accepts
 * analytics. Only loaded (see app.js) when the page has the banner, which
 * it only has when the site has a measurement id.
 *
 * The server says what the visitor chose before (data-consent-choice) and
 * whether the banner opens by itself (data-consent-required). A choice is
 * stored in a necessary cookie, "1.analytics" or "1.necessary", for
 * 12 months. Withdrawing turns the tag off and deletes the GA cookies.
 * Escape closes the banner without a choice (Chrome lets it regardless):
 * nothing optional loads, and the next page asks again.
 */
const GOOGLE_TAG_URL = 'https://www.googletagmanager.com/gtag/js?id=';
const ANALYTICS = 'analytics';
const NECESSARY = 'necessary';

/**
 * Whether a cookie name is one of Google Analytics' own: _ga, _ga_<id>, and
 * the older _gid and _gat that a previous setup may have left behind.
 */
export function isGoogleAnalyticsCookie(name) {
    return name === '_ga' || name.startsWith('_ga_') || name === '_gid' || name === '_gat' || name.startsWith('_gat_');
}

/**
 * The Domain attributes a cookie for this host may have been set with:
 * none, and every parent domain (GA sets its cookies on the widest one).
 */
export function cookieDomains(hostname) {
    const parts = hostname.split('.');
    const domains = [''];

    for (let index = 0; index < parts.length - 1; index++) {
        domains.push(`; Domain=.${parts.slice(index).join('.')}`);
    }

    return domains;
}

function removeGoogleAnalyticsCookies() {
    const names = document.cookie
        .split(';')
        .map((pair) => pair.split('=')[0].trim())
        .filter(isGoogleAnalyticsCookie);

    for (const name of names) {
        for (const domain of cookieDomains(window.location.hostname)) {
            document.cookie = `${name}=; Max-Age=0; Path=/${domain}`;
        }
    }
}

export function initCookieConsent(dialog) {
    const measurementId = dialog.dataset.measurementId;
    const cookieName = dialog.dataset.consentCookie;
    const version = dialog.dataset.consentVersion;
    const maxAge = Number(dialog.dataset.consentDays) * 24 * 60 * 60;

    const analyticsSwitch = dialog.querySelector('[data-consent-analytics]');
    const saveButton = dialog.querySelector('[data-consent-save]');
    const settingsButton = dialog.querySelector('[data-consent-settings]');
    const closeButton = dialog.querySelector('[data-consent-close]');
    const details = [...dialog.querySelectorAll('[data-consent-detail]')];

    let choice = dialog.dataset.consentChoice || null;
    let tagRequested = false;
    let returnFocusTo = null;

    function gtag() {
        // The Google tag reads the arguments object itself, not an array.
        // eslint-disable-next-line prefer-rest-params
        window.dataLayer.push(arguments);
    }

    function startAnalytics() {
        window[`ga-disable-${measurementId}`] = false;
        window.dataLayer = window.dataLayer || [];
        window.gtag = gtag;

        const config = {
            allow_google_signals: false,
            allow_ad_personalization_signals: false,
        };

        if (tagRequested) {
            gtag('consent', 'update', { analytics_storage: 'granted' });
            gtag('config', measurementId, config);

            return;
        }

        gtag('consent', 'default', {
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied',
            analytics_storage: 'denied',
        });
        gtag('consent', 'update', { analytics_storage: 'granted' });
        gtag('set', { cookie_expires: maxAge });
        gtag('js', new Date());
        gtag('config', measurementId, config);

        const script = document.createElement('script');
        script.async = true;
        script.src = GOOGLE_TAG_URL + encodeURIComponent(measurementId);
        document.head.append(script);
        tagRequested = true;
    }

    function stopAnalytics() {
        window[`ga-disable-${measurementId}`] = true;

        if (tagRequested) {
            gtag('consent', 'update', { analytics_storage: 'denied' });
        }

        removeGoogleAnalyticsCookies();
    }

    function storeChoice(newChoice) {
        const secure = window.location.protocol === 'https:' ? '; Secure' : '';

        document.cookie = `${cookieName}=${version}.${newChoice}; Max-Age=${maxAge}; Path=/; SameSite=Lax${secure}`;
        choice = newChoice;
        dialog.dataset.consentChoice = newChoice;

        if (newChoice === ANALYTICS) {
            startAnalytics();
        } else {
            stopAnalytics();
        }

        dialog.close();
    }

    function showDetails(shown) {
        settingsButton.setAttribute('aria-expanded', String(shown));
        saveButton.hidden = !shown;
        dialog.classList.toggle('is-detailed', shown);

        for (const detail of details) {
            detail.hidden = !shown;
        }
    }

    function open() {
        analyticsSwitch.checked = choice === ANALYTICS;
        closeButton.hidden = choice === null;
        showDetails(false);

        if (dialog.open) {
            return;
        }

        returnFocusTo = document.activeElement;
        dialog.showModal();
        dialog.focus();
    }

    dialog.querySelector('[data-consent-accept]').addEventListener('click', () => storeChoice(ANALYTICS));
    dialog.querySelector('[data-consent-necessary]').addEventListener('click', () => storeChoice(NECESSARY));
    saveButton.addEventListener('click', () => storeChoice(analyticsSwitch.checked ? ANALYTICS : NECESSARY));
    settingsButton.addEventListener('click', () => showDetails(settingsButton.getAttribute('aria-expanded') !== 'true'));
    analyticsSwitch.addEventListener('change', () => showDetails(true));
    closeButton.addEventListener('click', () => dialog.close());

    dialog.addEventListener('close', () => {
        if (returnFocusTo instanceof HTMLElement && returnFocusTo.isConnected) {
            returnFocusTo.focus();
        }

        returnFocusTo = null;
    });

    document.addEventListener('click', (event) => {
        const link = event.target.closest('[data-cookie-settings]');

        if (link) {
            event.preventDefault();
            open();
        }
    });

    if (choice === ANALYTICS) {
        startAnalytics();
    } else {
        removeGoogleAnalyticsCookies();
    }

    if (dialog.hasAttribute('data-consent-required')) {
        open();
    }
}
