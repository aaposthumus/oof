{{--
    A stamp: perforated edge in its tier colour (Safety Car: mustard), the
    art in a cream window, or a lock when the stamp is locked (no name, no
    art). Size: tiny, sm, md or lg. The stamp array comes from
    RacesController::stamp().
--}}
@props(['stamp', 'size' => 'md'])

@php
    $colour = $stamp['tier'] ?? ($stamp['shelf'] === 'safety_car' ? 'safety-car' : 'none');
@endphp

<span {{ $attributes->class(['stamp', "stamp--{$size}", "stamp--{$colour}", 'stamp--locked' => $stamp['locked']]) }}>
    <span class="stamp__edge">
        <span class="stamp__window">
            @if ($stamp['locked'])
                <svg class="stamp__lock" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7 10V7a5 5 0 0 1 10 0v3" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><rect x="4.5" y="10" width="15" height="11" rx="2.5" fill="currentColor"/><circle cx="12" cy="15.5" r="1.6" fill="#f3e6c9"/></svg>
                <span class="sr-only">Locked stamp</span>
            @elseif ($stamp['image'] !== null)
                <img src="{{ $stamp['image'] }}" srcset="{{ $stamp['srcset'] }}" sizes="(width >= 80rem) 320px, 210px" alt="{{ $stamp['name'] }}" class="stamp__art" loading="lazy" decoding="async">
            @else
                <span class="art-placeholder stamp__placeholder" role="img" aria-label="{{ $stamp['name'] }}"><span class="art-placeholder__label">stamp art · {{ $stamp['name'] }}</span></span>
            @endif
        </span>
    </span>
</span>
