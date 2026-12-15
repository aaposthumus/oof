/**
 * Races overview countdown: ticks every second towards the next round's
 * lights out (data-lights-out, UTC). At zero the tiles hide and the title
 * says the race is on.
 */
export function initLightsOut(root) {
    const lightsOut = Date.parse(root.dataset.lightsOut);
    const tiles = root.querySelector('[data-lights-out-tiles]');
    const title = root.querySelector('[data-lights-out-title]');

    if (Number.isNaN(lightsOut) || !tiles) {
        return;
    }

    const fields = {
        days: tiles.querySelector('[data-lights-out-days]'),
        hours: tiles.querySelector('[data-lights-out-hours]'),
        minutes: tiles.querySelector('[data-lights-out-min]'),
        seconds: tiles.querySelector('[data-lights-out-sec]'),
    };

    const pad = (value) => String(value).padStart(2, '0');

    let timer = null;

    function tick() {
        const secondsLeft = Math.max(0, Math.floor((lightsOut - Date.now()) / 1000));

        if (secondsLeft === 0) {
            tiles.hidden = true;
            title.textContent = 'Lights out: the race is on';
            clearInterval(timer);

            return;
        }

        fields.days.textContent = pad(Math.floor(secondsLeft / 86400));
        fields.hours.textContent = pad(Math.floor((secondsLeft % 86400) / 3600));
        fields.minutes.textContent = pad(Math.floor((secondsLeft % 3600) / 60));
        fields.seconds.textContent = pad(secondsLeft % 60);
    }

    tick();
    timer = setInterval(tick, 1000);
}

document.querySelectorAll('[data-lights-out]').forEach(initLightsOut);
