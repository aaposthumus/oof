import './site-header';
import './countdown';
import './privacy-toc';
import './contact-turnstile';
import './local-time';
import './lights-out';
import './stamp-overlay';
import './cast-select';
import './stamp-book';

/**
 * Images that Blade shows through Vite::asset(). Exported so the bundler keeps them in the manifest.
 */
export const images = import.meta.glob(['../images/ui/oof-label.png', '../images/ui/oof-menu-pattern.svg', '../images/ui/footprints-race-gag.png', '../images/ui/footprints-trail.png'], { eager: true, query: '?url', import: 'default' });
