@php
    use App\Support\Oofies\OofiesSeason;

    $sides = [
        ['key' => 'glory', 'eyebrow' => 'Glory side', 'title' => 'Glory', 'cards' => $oofies->glory],
        ['key' => 'oof', 'eyebrow' => 'OOF side', 'title' => 'OOF', 'cards' => $oofies->oof],
    ];
@endphp

<x-layouts.site :title="'The Oofies '.$year.' · OOF!'" class="leaderboard-page">
    <div class="leaderboard">
        <section class="leaderboard-intro">
            <div class="leaderboard-intro__top">
                <span class="race-eyebrow leaderboard-intro__eyebrow">
                    <span class="leaderboard-intro__stripes" aria-hidden="true"><span></span><span></span><span></span></span>
                    <span>The Oofies · {{ $year }}</span>
                </span>

                <nav class="season-switcher book-intro__seasons" aria-label="Season">
                    @if ($previousYear)
                        <a href="{{ OofiesSeason::url($previousYear) }}" class="season-switcher__arrow" aria-label="Previous season: {{ $previousYear }}" rel="prev">‹</a>
                    @else
                        <span class="season-switcher__arrow is-disabled" aria-hidden="true">‹</span>
                    @endif
                    <span class="season-switcher__year" aria-current="page">{{ $year }}</span>
                    @if ($nextYear)
                        <a href="{{ OofiesSeason::url($nextYear) }}" class="season-switcher__arrow" aria-label="Next season: {{ $nextYear }}" rel="next">›</a>
                    @else
                        <span class="season-switcher__arrow is-disabled" aria-hidden="true">›</span>
                    @endif
                </nav>
            </div>

            <h1 class="leaderboard-intro__title">{{ $text['headline'] }}</h1>
            <p class="leaderboard-intro__lead">{{ $text['intro'] }}</p>
        </section>

        @if (! $oofies->isAwarded())
            <p class="races-empty leaderboard-empty" data-oofies-pending>{{ $text['pending'] }}</p>
        @else
            @foreach ($oofies->champions() as $champion)
                @php($driver = $champion['driver'])
                <section class="driver-hero" aria-label="OOFscore Champion" data-oofies-champion>
                    <x-cast-plate :driver="$driver" size="lg" :eager="$loop->first" class="driver-hero__plate" />

                    <div class="driver-hero__text">
                        <span class="race-eyebrow">OOFscore Champion · {{ $year }}</span>
                        @if ($driver->url())
                            <h2 class="driver-hero__title" style="--name-length: {{ min(mb_strlen($driver->label()), 13) }}"><x-nickname as="a" :name="$driver->label()" href="{{ $driver->url() }}" /></h2>
                        @else
                            <x-nickname as="h2" :name="$driver->label()" class="driver-hero__title" style="--name-length: {{ min(mb_strlen($driver->label()), 13) }}" />
                        @endif
                        @if ($driver->teamPunName)
                            <p class="driver-hero__team">{{ $driver->teamPunName }}</p>
                        @endif
                        @if ($champion['winner']->detail !== '')
                            <p class="driver-hero__motto">{{ $champion['winner']->detail }}</p>
                        @endif
                        @if ($oofies->champion->stamp['description'])
                            <p class="driver-hero__motto">{{ $oofies->champion->stamp['description'] }}</p>
                        @endif
                        @if ($driver->url())
                            <a href="{{ $driver->url() }}" class="race-link">See the trophy cabinet →</a>
                        @endif
                    </div>
                </section>
            @endforeach

            <div class="race-sessions">
                @foreach ($sides as $side)
                    @continue($side['cards']->isEmpty())
                    <section class="race-session" aria-labelledby="oofies-{{ $side['key'] }}" data-oofies-side="{{ $side['key'] }}">
                        <div class="race-session__head">
                            <div class="race-session__titles">
                                <span class="race-eyebrow race-eyebrow--small">{{ $side['eyebrow'] }}</span>
                                <h2 id="oofies-{{ $side['key'] }}" class="race-session__title">{{ $side['title'] }}</h2>
                            </div>
                            <span class="race-session__count">{{ $side['cards']->count() }} {{ Str::plural('Oofie', $side['cards']->count()) }}</span>
                        </div>

                        <ul class="stamp-tiles">
                            @foreach ($side['cards'] as $card)
                                <li class="stamp-tile">
                                    <x-oofies.card :card="$card" />
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.site>
