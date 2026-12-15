{{--
    An image from App\Support\Races\Artwork, filling its frame, or the
    placeholder in exactly the same frame when the file is not there yet:
    a cream card with kraft stripes and a handwritten label saying what
    belongs there. The frame (size, radius) comes from the parent.
    Eager: load at once, for art above the fold.
--}}
@props(['image', 'width' => 800, 'sizes' => null, 'alt' => null, 'label' => true, 'eager' => false])

@php
    $widths = collect(config('races.art_widths'))->filter(fn (int $w): bool => $w <= $width * 2 && $w >= $width / 2);
@endphp

@if ($image->exists())
    <img
        {{ $attributes->class(['art']) }}
        src="{{ $image->url($width) }}"
        srcset="{{ $widths->map(fn (int $w): string => $image->url($w).' '.$w.'w')->implode(', ') }}"
        @if ($sizes) sizes="{{ $sizes }}" @endif
        alt="{{ $alt ?? $image->alt }}"
        loading="{{ $eager ? 'eager' : 'lazy' }}"
        decoding="async"
    >
@else
    <span {{ $attributes->class(['art', 'art-placeholder']) }} role="img" aria-label="{{ $alt ?? ($image->alt !== '' ? $image->alt : $image->label) }}" data-art-placeholder="{{ $image->relativePath() }}">
        @if ($label)
            <span class="art-placeholder__label">{{ $image->label }}</span>
        @endif
    </span>
@endif
