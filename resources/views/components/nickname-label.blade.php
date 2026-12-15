{{--
    A driver's nickname (or any name) on a strip of tape, handwritten.
    Size: sm, md or lg.
--}}
@props(['size' => 'md'])

<span {{ $attributes->class(['nickname-label', "nickname-label--{$size}"]) }}>{{ $slot }}</span>
