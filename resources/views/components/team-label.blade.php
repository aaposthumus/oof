{{--
    A driver's team under his nickname, by pun name only, in the style of the
    cast preview card's team label. Nothing without a name. It stays on one
    line and is left out where its line is too narrow for it.
--}}
@props(['name' => null])

@if (filled($name))
    <span {{ $attributes->class(['team-label']) }}><span class="team-label__name">{{ $name }}</span></span>
@endif
