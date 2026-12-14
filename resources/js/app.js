import './site-header';
import './countdown';

/**
 * Images that Blade shows through Vite::asset(). Exported so the bundler keeps them in the manifest.
 */
export const images = import.meta.glob(['../images/ui/oof-label.png', '../images/ui/oof-menu-pattern.svg'], { eager: true, query: '?url', import: 'default' });
