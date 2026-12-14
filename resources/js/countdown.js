/**
 * Holding page countdown: ticks every second towards data-reveal-at. At
 * zero the tiles are hidden and the heading says the box is open.
 */
export function initCountdown(root) {
    const revealAt = Date.parse(root.dataset.revealAt);
    const tiles = root.querySelector('[data-countdown-tiles]');
    const title = root.querySelector('[data-countdown-title]');

    if (Number.isNaN(revealAt) || !tiles) {
        return;
    }

    const fields = {
        days: tiles.querySelector('[data-countdown-days]'),
        hours: tiles.querySelector('[data-countdown-hours]'),
        minutes: tiles.querySelector('[data-countdown-minutes]'),
        seconds: tiles.querySelector('[data-countdown-seconds]'),
    };

    const pad = (value) => String(value).padStart(2, '0');

    let timer = null;

    function tick() {
        const secondsLeft = Math.max(0, Math.floor((revealAt - Date.now()) / 1000));

        if (secondsLeft === 0) {
            tiles.hidden = true;
            title.textContent = 'The box is open';
            clearInterval(timer);

            return;
        }

        fields.days.textContent = String(Math.floor(secondsLeft / 86400));
        fields.hours.textContent = pad(Math.floor((secondsLeft % 86400) / 3600));
        fields.minutes.textContent = pad(Math.floor((secondsLeft % 3600) / 60));
        fields.seconds.textContent = pad(secondsLeft % 60);
    }

    tick();
    timer = setInterval(tick, 1000);
}

const countdown = document.querySelector('[data-countdown]');

if (countdown) {
    initCountdown(countdown);
}
