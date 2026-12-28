import './site-header';
import './countdown';
import './privacy-toc';
import './contact-turnstile';
import './local-time';
import './lights-out';
import './contact-popup';
import './stamp-overlay';
import './cast-select';
import './stamp-book';
import './nickname-fit';

/**
 * The cookie banner, and with it everything analytics, only loads on pages
 * that have it: none when the site has no measurement id.
 */
const cookieConsent = document.querySelector('[data-cookie-consent]');

if (cookieConsent) {
    import('./cookie-consent').then(({ initCookieConsent }) => initCookieConsent(cookieConsent));
}

/**
 * Images that Blade shows through Vite::asset(). Exported so the bundler keeps them in the manifest.
 */
export const images = import.meta.glob(['../images/ui/oof-label.png', '../images/ui/oof-menu-pattern.svg', '../images/ui/footprints-race-gag.png', '../images/ui/footprints-trail.png'], { eager: true, query: '?url', import: 'default' });
