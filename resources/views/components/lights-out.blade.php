{{--
    The countdown to a weekend's lights out, ticking in the browser
    (resources/js/lights-out.js): days, hours, minutes and seconds on paper
    tiles, worked out on the server for the first paint. With "when", the
    start time shows beside the title in the visitor's own time zone.
--}}
@props(['weekend', 'when' => false])

@php($left = (int) max(0, now()->diffInSeconds($weekend->lightsOutAt(), false)))

<div {{ $attributes->class(['lights-out']) }} data-lights-out="{{ $weekend->lightsOutAt()->toIso8601ZuluString() }}">
    <span class="lights-out__head">
        <span class="lights-out__title" data-lights-out-title>Lights out in</span>
        @if ($when)
            <x-local-time :at="$weekend->lightsOutAt()" :round="$weekend->round" format="long" class="lights-out__when" />
        @endif
    </span>
    <div class="lights-out__tiles" data-lights-out-tiles>
        @foreach (['days' => intdiv($left, 86400), 'hours' => intdiv($left % 86400, 3600), 'min' => intdiv($left % 3600, 60), 'sec' => $left % 60] as $unit => $value)
            <div class="lights-out__tile">
                <span class="lights-out__value" data-lights-out-{{ $unit }}>{{ str_pad((string) $value, 2, '0', STR_PAD_LEFT) }}</span>
                <span class="lights-out__unit">{{ $unit }}</span>
            </div>
        @endforeach
    </div>
</div>
