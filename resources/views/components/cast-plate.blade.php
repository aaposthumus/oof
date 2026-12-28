{{--
    A driver's full character on a cream plate: the team colour as a bar on
    top, the racing number in a roundel and the nickname on tape crossing
    the plate's bottom edge, with the
    team's pun name under it (md only). Before his reveal: the silhouette, "???" and
    no number. Size: md (the Cast page's selected racer) or lg (the
    driver page's hero, with a kraft sheet behind it). With a measured
    figure box (oof:figure-boxes) every figure is shown at the same share
    of the plate's width with the feet on one baseline; without one, the
    image is shown whole.
--}}
@props(['driver', 'size' => 'md', 'eager' => false])

@php
    $figure = $driver->hidden() ? null : $driver->character->figureBox();
@endphp

<figure {{ $attributes->class(['cast-plate', "cast-plate--{$size}", 'cast-plate--hidden' => $driver->hidden()]) }} style="--plate-colour: {{ $driver->colour() }}">
    @if ($size === 'lg')
        <span class="cast-plate__kraft" aria-hidden="true"></span>
    @endif
    <span class="cast-plate__paper">
        <span class="cast-plate__bar" aria-hidden="true"></span>
        <span @class(['cast-plate__stage', 'cast-plate__stage--figure' => $figure])>
            @if ($driver->hidden())
                <x-silhouette class="cast-plate__image" />
            @else
                <x-art :image="$driver->character" :width="800" sizes="(width >= 80rem) 600px, 90vw" :alt="''" :eager="$eager" class="cast-plate__image" :style="$figure?->style()" />
            @endif
        </span>
        @if ($driver->number() !== null)
            <x-roundel :number="$driver->number()" :size="$size === 'lg' ? 'xl' : 'lg'" class="cast-plate__number" />
        @endif
    </span>
    <x-nickname as="figcaption" :name="$driver->label()" class="cast-plate__name" />
    @if ($size === 'md' && $driver->teamPunName)
        <span class="cast-plate__team">{{ $driver->teamPunName }}</span>
    @endif
</figure>
