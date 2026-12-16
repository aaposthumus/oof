{{--
    The stamp overlay, once per page: a dialog that resources/js/stamp-overlay.js
    fills from the <template> of the stamp tapped (<x-stamp-overlay.entry>).
    A centred card on desktop, a panel sliding up from the bottom on mobile.
    Every page with stamps uses it: give a tile data-stamp-open="<template id>".
    Wide: a wider card on desktop, for entries with two columns (the Stamp Book).
--}}
@props(['wide' => false])

<dialog @class(['stamp-overlay', 'stamp-overlay--wide' => $wide]) aria-label="Stamp" data-stamp-overlay>
    <div class="stamp-overlay__panel">
        <button type="button" class="stamp-overlay__close" data-stamp-overlay-close aria-label="Close">×</button>
        <div class="stamp-overlay__body" data-stamp-overlay-body></div>
    </div>
</dialog>
