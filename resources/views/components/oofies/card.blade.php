{{--
    One Oofie on the Oofies page, built from the stamp tile and the stamp
    sheet: the stamp, its name, how it's earned and its winners, each with
    what they won it for. Most Collected lists one row per stamp topped
    ("Fine Dining ×4") with every driver who shares it. A locked card shows
    only the lock and why. The card is an App\Support\Oofies\OofieCard.
--}}
@props(['card'])

@php($stamp = $card->stamp)

<article {{ $attributes->class(['stamp-tile__button', 'stamp-tile__button--static']) }} data-oofie="{{ $card->locked ? 'locked' : $card->key() }}">
    <div class="stamp-tile__head">
        <x-stamp :stamp="$stamp" size="sm" class="stamp-tile__stamp" />
        <div class="stamp-tile__titles">
            @if ($card->locked)
                <h3 class="stamp-tile__name stamp-tile__name--locked">Locked</h3>
            @else
                <h3 class="stamp-tile__name">{{ $stamp['name'] }}</h3>
            @endif
        </div>
    </div>

    @if ($card->locked)
        <p class="stamp-sheet__locked">{{ config('oofies.locked.'.$card->lockReason()) }}</p>
    @else
        @if ($stamp['description'])
            <p class="stamp-sheet__description">{{ $stamp['description'] }}</p>
        @endif

        <ul class="stamp-sheet__earnings">
            @if ($card->isGrouped())
                @foreach ($card->groups() as $group)
                    <li class="stamp-sheet__earning stamp-sheet__earning--plain" data-oofie-group>
                        <span class="stamp-sheet__who">{{ $group['label'] }}</span>
                        <span class="stamp-tile__earners">
                            @foreach ($group['winners'] as $winner)
                                @if ($winner->earner->url)
                                    <a href="{{ $winner->earner->url }}" class="stamp-tile__earner">
                                        <x-headshot :earner="$winner->earner" size="sm" />
                                        <x-nickname :name="$winner->earner->label" class="stamp-sheet__when" />
                                        <x-team-label :name="$winner->earner->teamPunName" />
                                    </a>
                                @else
                                    <span class="stamp-tile__earner">
                                        <x-headshot :earner="$winner->earner" size="sm" />
                                        <x-nickname :name="$winner->earner->label" class="stamp-sheet__when" />
                                        <x-team-label :name="$winner->earner->teamPunName" />
                                    </span>
                                @endif
                            @endforeach
                        </span>
                    </li>
                @endforeach
            @else
                @foreach ($card->winners as $winner)
                    <li class="stamp-sheet__earning">
                        <x-headshot :earner="$winner->earner" size="sm" />
                        @if ($winner->earner->url)
                            <x-nickname as="a" :name="$winner->earner->label" href="{{ $winner->earner->url }}" class="stamp-sheet__who" />
                        @else
                            <x-nickname :name="$winner->earner->label" class="stamp-sheet__who" />
                        @endif
                        <x-team-label :name="$winner->earner->teamPunName" />
                        @if ($winner->detail !== '')
                            <span class="stamp-sheet__when">{{ $winner->detail }}</span>
                        @endif
                    </li>
                @endforeach
            @endif
        </ul>
    @endif
</article>
