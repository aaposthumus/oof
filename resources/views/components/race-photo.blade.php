{{--
    A round's circuit backdrop as a taped polaroid with "Monaco · Round 8"
    underneath: the race page's hero picture, also on the home page.
--}}
@props(['round', 'backdrop'])

@php($place = \App\Support\Races\TrackTime::place($round))

<figure {{ $attributes->class(['race-photo']) }}>
    <span class="race-photo__backing" aria-hidden="true"></span>
    <span class="race-photo__paper">
        <span class="race-photo__picture">
            <x-art :image="$backdrop" :width="800" sizes="(width >= 80rem) 640px, 90vw" eager class="race-photo__image" />
        </span>
        <figcaption class="race-photo__caption">{{ $place }} · Round {{ $round->round_number }}</figcaption>
    </span>
    <x-tape size="large" />
</figure>
