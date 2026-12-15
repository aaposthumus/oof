{{--
    One strip of tape centred on the top edge of its card. Put it inside the
    card, which must be positioned (position: relative).
    Size: small (small cards), medium (panels) or large (the polaroid).
--}}
@props(['size' => 'medium'])

@php
    if (! in_array($size, ['small', 'medium', 'large'], true)) {
        throw new InvalidArgumentException("Unknown tape size [{$size}]: use small, medium or large.");
    }
@endphp

<div {{ $attributes->class(['tape', "tape--{$size}"]) }} aria-hidden="true" data-tape></div>
