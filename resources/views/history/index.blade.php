<x-layouts.site title="History · OOF!" class="leaderboard-page">
    <div class="leaderboard">
        <section class="leaderboard-intro">
            <div class="leaderboard-intro__top">
                <span class="race-eyebrow leaderboard-intro__eyebrow">
                    <span class="leaderboard-intro__stripes" aria-hidden="true"><span></span><span></span><span></span></span>
                    <span>History · {{ $firstYear }} onwards</span>
                </span>
            </div>

            <h1 class="leaderboard-intro__title">Every season, one glue stick</h1>
            <p class="leaderboard-intro__lead">Who topped the OOFscore, who won the most and who started up front, season by season, with every page of each one.</p>
        </section>

        @foreach ($seasons as $season)
            <div @class(['race-sessions', 'history-season', 'history-season--band' => $loop->even])>
                <section class="race-session" aria-labelledby="history-{{ $season['year'] }}" data-history-season="{{ $season['year'] }}">
                    <div class="race-session__head">
                        <div class="race-session__titles">
                            <span class="race-eyebrow race-eyebrow--small">Season</span>
                            <h2 id="history-{{ $season['year'] }}" class="race-session__title">{{ $season['year'] }}</h2>
                        </div>
                    </div>

                    <div class="race-section-head">
                    @if ($season['oofies']->isNotEmpty())
                        <ul class="stamp-sheet__earnings">
                            @foreach ($season['oofies'] as $oofie)
                                @if ($oofie['locked'])
                                    <li class="stamp-sheet__earning stamp-sheet__earning--plain" data-history-oofie="locked">
                                        <span class="stamp-sheet__who">Locked</span>
                                        <span class="stamp-sheet__when">{{ config('oofies.locked.locked') }}</span>
                                    </li>
                                @else
                                    @foreach ($oofie['winners'] as $winner)
                                        <li class="stamp-sheet__earning" data-history-oofie="{{ $oofie['key'] }}">
                                            <x-headshot :earner="$winner->earner" size="sm" />
                                            @if ($winner->earner->url)
                                                <x-nickname as="a" :name="$winner->earner->label" href="{{ $winner->earner->url }}" class="stamp-sheet__who" />
                                            @else
                                                <x-nickname :name="$winner->earner->label" class="stamp-sheet__who" />
                                            @endif
                                            <span class="stamp-sheet__when">{{ implode(' · ', array_filter([$oofie['name'], $winner->detail])) }}</span>
                                        </li>
                                    @endforeach
                                @endif
                            @endforeach
                        </ul>
                    @endif

                    @if ($season['links'] !== [])
                        <nav class="history-links" aria-label="{{ $season['year'] }} pages">
                            <span class="race-eyebrow race-eyebrow--small">Pages</span>
                            @foreach ($season['links'] as $link)
                                <a href="{{ $link['url'] }}" class="race-link">{{ $link['label'] }}</a>
                            @endforeach
                        </nav>
                    @endif
                    </div>
                </section>
            </div>
        @endforeach
    </div>
</x-layouts.site>
