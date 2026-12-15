import './site-header';
import './countdown';
import './privacy-toc';
import './contact-turnstile';

/**
 * Images that Blade shows through Vite::asset(). Exported so the bundler keeps them in the manifest.
 */
export const images = import.meta.glob(['../images/ui/oof-label.png', '../images/ui/oof-menu-pattern.svg', '../images/ui/footprints-race-gag.png'], { eager: true, query: '?url', import: 'default' });
