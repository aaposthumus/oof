{{--
    The stamp of the weekend (StampOfTheWeekend picks it): the stamp, which
    opens its overlay, its name and badges, and who earned it. On the race
    page and the home page. The pick is the array RacesController builds:
    stamp, earner and earnings.
--}}
@props(['pick', 'id' => 'stamp-sotw', 'titleId' => 'race-sotw-title'])

@php($stamp = $pick['stamp'])

<div {{ $attributes->class(['sotw-card']) }}>
    <span id="{{ $titleId }}" class="sotw-card__flag">Stamp of the weekend</span>
    <button type="button" class="sotw-card__stamp" data-stamp-open="{{ $id }}" aria-label="{{ $stamp['locked'] ? 'Locked stamp' : $stamp['name'] }}">
        <x-stamp :stamp="$stamp" size="lg" />
    </button>
    <div class="sotw-card__text">
        @if ($stamp['locked'])
            <p class="sotw-card__name sotw-card__name--locked">Locked until it's earned this season</p>
        @else
            <p class="sotw-card__name">{{ $stamp['name'] }}</p>
            <div class="stamp-badges">
                @if ($stamp['tier'])
                    <span class="stamp-badge stamp-badge--{{ $stamp['tier'] }}">{{ ucfirst($stamp['tier']) }}</span>
                @endif
                <span class="stamp-badge stamp-badge--shelf-{{ $stamp['shelf'] }}">{{ \App\Enums\AchievementShelf::tryFrom($stamp['shelf'])?->badgeLabel() }}</span>
            </div>
        @endif
        <div class="sotw-card__earner">
            <x-headshot :earner="$pick['earner']" size="lg" number />
            @if ($pick['earner']->url)
                <a href="{{ $pick['earner']->url }}" class="sotw-card__earner-link"><x-nickname :name="$pick['earner']->label" class="nickname-label nickname-label--lg" /></a>
            @else
                <x-nickname :name="$pick['earner']->label" class="nickname-label nickname-label--lg" />
            @endif
        </div>
    </div>
</div>
<x-stamp-overlay.entry :id="$id" :stamp="$stamp" :earnings="$pick['earnings']" />
