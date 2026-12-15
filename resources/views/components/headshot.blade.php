{{--
    Who earned a stamp, in a round frame in their team's colour: the
    headshot, or the kraft placeholder with their number roundel. With
    number: the roundel under the frame. Times above 1: a "×2" badge.
    Size: sm, md or lg.
--}}
@props(['earner', 'size' => 'md', 'times' => 1, 'number' => false])

@php
    $showNumber = $earner->number !== null && ($number || ! $earner->headshot->exists());
@endphp

<span {{ $attributes->class(['headshot', "headshot--{$size}"]) }} style="--headshot-ring: {{ $earner->colour }}">
    <span class="headshot__frame">
        <x-art :image="$earner->headshot" :width="240" :alt="''" :label="false" class="headshot__image" />
    </span>

    @if ($showNumber)
        <x-roundel :number="$earner->number" size="xs" class="headshot__number" />
    @endif

    @if ($times > 1)
        <span class="headshot__times">×{{ $times }}</span>
    @endif
</span>
