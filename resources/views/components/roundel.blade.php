{{--
    A number in a cream roundel with a charcoal ring: round numbers, car
    numbers, ranks. Size: xs, sm, md, lg or xl. Muted: the quiet outline of
    rounds still to come. Gold: first place.
--}}
@props(['number', 'size' => 'md', 'muted' => false, 'gold' => false])

<span {{ $attributes->class(['roundel', "roundel--{$size}", 'roundel--muted' => $muted, 'roundel--gold' => $gold]) }}>{{ $number }}</span>
