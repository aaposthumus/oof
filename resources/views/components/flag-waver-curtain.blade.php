{{--
    The flag-waver behind a theatre curtain: two paper panels hanging the
    full height from a rod along the top edge. Closed, they meet in the
    middle with a slight overlap, and the flag-waver's outline (its mask,
    App\Support\Races\Artwork::flagWaverShadow) shows through the fabric as a
    backlit shadow, broken a little at the overlap. Without a mask the
    curtain stays closed without a shadow. Revealed, the panels gather at
    the sides and the whole flag-waver shows, flag included.
    The shadow's values live in .curtain-stage in resources/css/app.css.
--}}
@props(['image', 'shadow', 'revealed' => false])

<div {{ $attributes->class(['curtain-stage', 'is-open' => $revealed]) }} data-curtain>
    @if ($revealed)
        <span class="curtain-stage__reveal">
            <x-art :image="$image" :width="800" sizes="(width >= 80rem) 560px, 90vw" class="curtain-stage__image" />
        </span>
    @endif
    <span class="curtain curtain--left" aria-hidden="true"></span>
    <span class="curtain curtain--right" aria-hidden="true"></span>
    @unless ($revealed)
        @if ($shadow->exists())
            <span class="curtain-stage__backlight" aria-hidden="true"></span>
            @foreach (['left', 'right'] as $panel)
                <span class="curtain-stage__shadow curtain-stage__shadow--{{ $panel }}" style="--curtain-shadow-mask: url('{{ $shadow->url(480) }}')" aria-hidden="true" data-curtain-shadow>
                    <span class="curtain-stage__shadow-shape"></span>
                </span>
            @endforeach
        @endif
        <span class="curtain-stage__seam" aria-hidden="true"></span>
    @endunless
    <span class="curtain-stage__rod" aria-hidden="true"></span>
    @unless ($revealed)
        <span class="curtain-stage__note">after the race</span>
    @endunless
</div>
