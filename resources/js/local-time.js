/**
 * Clock times in the visitor's own time zone. Each <time data-local-time>
 * carries a UTC datetime and shows the track's local time until this runs;
 * then it reads "Sun 15:00 your time" (format "time") or
 * "Sunday 30 May, 15:00 your time" (format "long").
 */
export function formatLocalTime(date, format) {
    const time = new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', hour12: false }).format(date);

    if (format === 'long') {
        const day = new Intl.DateTimeFormat('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }).format(date).replace(',', '');

        return `${day}, ${time} your time`;
    }

    const weekday = new Intl.DateTimeFormat('en-GB', { weekday: 'short' }).format(date);

    return `${weekday} ${time} your time`;
}

document.querySelectorAll('time[data-local-time]').forEach((element) => {
    const date = new Date(element.getAttribute('datetime'));

    if (Number.isNaN(date.getTime())) {
        return;
    }

    element.textContent = formatLocalTime(date, element.dataset.localTime);
});
