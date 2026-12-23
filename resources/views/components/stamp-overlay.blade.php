{{--
    The stamp overlay, once per page: a dialog that resources/js/stamp-overlay.js
    fills from the <template> of the stamp tapped (<x-stamp-overlay.entry>).
    A centred card on desktop, a panel sliding up from the bottom on mobile.
    Every page with stamps uses it: give a tile data-stamp-open="<template id>".
    Wide: a wider card on desktop, for entries with two columns (the Stamp Book).

    With a slot it holds popups instead (the holding page): one
    [data-popup="name"] per popup, opened by data-popup-open="name". $open
    names the one showing on arrival, also without JavaScript.
--}}
@props(['wide' => false, 'open' => null])

@php($holdsPopups = $slot->isNotEmpty())

<dialog
    @class(['stamp-overlay', 'stamp-overlay--wide' => $wide, 'stamp-overlay--popups' => $holdsPopups])
    aria-label="{{ $open === null ? 'Stamp' : ucfirst($open) }}"
    data-stamp-overlay
    @if ($open !== null) data-popup-initial="{{ $open }}" open @endif
>
    <div class="stamp-overlay__panel">
        <form method="dialog" class="stamp-overlay__dismiss">
            <button class="stamp-overlay__close" data-stamp-overlay-close aria-label="Close">×</button>
        </form>
        <div class="stamp-overlay__body" data-stamp-overlay-body>{{ $slot }}</div>
    </div>
</dialog>
