/**
 * The Cast page's selected racer (desktop): hovering or focusing a headshot
 * in the grid shows that driver large on the right, from his <template>.
 * The last one hovered stays; clicking opens his driver page (a plain link).
 */
const select = document.querySelector('[data-cast-select]');

if (select) {
    const body = select.querySelector('[data-cast-selected-body]');
    const picks = select.querySelectorAll('[data-cast-pick]');

    const show = (pick) => {
        const template = document.getElementById(pick.dataset.castPick);

        if (!(template instanceof HTMLTemplateElement) || pick.classList.contains('is-selected')) {
            return;
        }

        body.replaceChildren(template.content.cloneNode(true));
        picks.forEach((other) => other.classList.toggle('is-selected', other === pick));
    };

    picks.forEach((pick) => {
        pick.addEventListener('mouseenter', () => show(pick));
        pick.addEventListener('focusin', () => show(pick));
    });
}
