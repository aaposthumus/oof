/**
 * Privacy page "On this page" list: marks the section being read. A section
 * is current once its top has passed a third of the way down the window.
 * A clicked item stays current through the jump, until the visitor scrolls
 * again. Without JavaScript the list is plain links.
 */
export function initPrivacyToc(toc) {
    const entries = [...toc.querySelectorAll('[data-privacy-toc-link]')]
        .map((link) => ({ link, section: document.getElementById(decodeURIComponent(link.hash.slice(1))) }))
        .filter((entry) => entry.section !== null);

    if (entries.length === 0) {
        return;
    }

    let pinned = null;

    function setCurrent(current) {
        for (const entry of entries) {
            const isCurrent = entry === current;

            entry.link.classList.toggle('is-current', isCurrent);

            if (isCurrent) {
                entry.link.setAttribute('aria-current', 'true');
            } else {
                entry.link.removeAttribute('aria-current');
            }
        }
    }

    function currentFromScroll() {
        const readingLine = window.innerHeight / 3;
        let current = entries[0];

        for (const entry of entries) {
            if (entry.section.getBoundingClientRect().top <= readingLine) {
                current = entry;
            }
        }

        return current;
    }

    // Browsers fire scroll events at most once per frame, so updating straight away is cheap enough.
    function update() {
        setCurrent(pinned ?? currentFromScroll());
    }

    for (const entry of entries) {
        entry.link.addEventListener('click', () => {
            pinned = entry;
            setCurrent(entry);
        });
    }

    // Scrolling by the visitor ends a pin; the click that pins comes after its own pointerdown or keydown.
    for (const type of ['wheel', 'touchstart', 'pointerdown', 'keydown']) {
        window.addEventListener(type, () => {
            pinned = null;
        }, { passive: true });
    }

    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);

    pinned = entries.find((entry) => entry.link.hash === window.location.hash) ?? null;
    update();
}

const toc = document.querySelector('[data-privacy-toc]');

if (toc) {
    initPrivacyToc(toc);
}
