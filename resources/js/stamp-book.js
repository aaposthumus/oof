/**
 * The Stamp Book's driver picker: a <details> with one link per driver,
 * which works without JavaScript. Here it closes on Escape and on a click
 * outside it.
 */
const picker = document.querySelector('[data-book-picker]');

if (picker) {
    document.addEventListener('click', (event) => {
        if (picker.open && !picker.contains(event.target)) {
            picker.open = false;
        }
    });

    picker.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && picker.open) {
            picker.open = false;
            picker.querySelector('summary').focus();
        }
    });
}
