{{--
    The rarest stamps of a shelf as cards: the stamp with its total count
    ("×2", across every season since 2023) as a badge on its bottom-left
    corner, its name, and under it every holder once per season, each
    linking to the stamp's Stamp Book page of that season (Stamp Book pages
    are per season). A locked stamp shows only the lock and why. The stamps
    are App\Support\History\RareStamp.
--}}
@props(['stamps'])

<ul {{ $attributes->class(['stamp-tiles']) }}>
    @foreach ($stamps as $rare)
        <li class="stamp-tile" data-rare-stamp="{{ $rare->locked ? 'locked' : $rare->achievement->key }}">
            <div class="stamp-tile__button stamp-tile__button--static">
                <div class="stamp-tile__head">
                    <span class="history-rare__art">
                        <x-stamp :stamp="$rare->stamp" size="sm" class="stamp-tile__stamp" />
                        <span class="stamp-tile__total history-rare__count">×{{ $rare->count }}</span>
                    </span>
                    <div class="stamp-tile__titles">
                        @if ($rare->locked)
                            <h3 class="stamp-tile__name stamp-tile__name--locked">Locked</h3>
                            <span class="stamp-sheet__locked">{{ config('oofies.locked.locked') }}</span>
                        @else
                            <h3 class="stamp-tile__name">{{ $rare->stamp['name'] }}</h3>
                            <div class="stamp-tile__earners">
                                @foreach ($rare->holders as $holder)
                                    <a href="{{ $holder['url'] }}" class="stamp-tile__earner" data-rare-holder="{{ $holder['year'] }}">
                                        <x-headshot :earner="$holder['earner']" size="md" :times="$holder['times']" />
                                        <x-nickname :name="$holder['earner']->label" class="nickname-label nickname-label--sm" />
                                        <x-team-label :name="$holder['earner']->teamPunName" />
                                        <span class="stamp-sheet__when">{{ $holder['year'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </li>
    @endforeach
</ul>
