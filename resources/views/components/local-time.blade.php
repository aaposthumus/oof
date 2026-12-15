{{--
    A clock time, shown in the visitor's own time zone with a small label
    ("Sun 15:00 your time") by resources/js/local-time.js. Without
    JavaScript it falls back to the track's local time with the zone shown
    ("15:00 local time, Monaco"). Format: time ("Sun 15:00") or long
    ("Sunday 30 May, 15:00").
--}}
@props(['at', 'round', 'format' => 'time'])

@php
    $local = \App\Support\Races\TrackTime::local($round, $at);
    $fallback = $format === 'long'
        ? $local->format('l j F, H:i').' '.(\App\Support\Races\TrackTime::zone($round) === 'UTC' ? 'UTC' : 'local time, '.\App\Support\Races\TrackTime::place($round))
        : \App\Support\Races\TrackTime::fallback($round, $at, weekday: true);
@endphp

<time {{ $attributes->class(['local-time']) }} datetime="{{ $at->toIso8601ZuluString() }}" data-local-time="{{ $format }}">{{ $fallback }}</time>
