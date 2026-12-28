<x-layouts.site title="Hall of Fame and Shame · OOF!" class="leaderboard-page">
    <div class="leaderboard">
        <section class="leaderboard-intro">
            <div class="leaderboard-intro__top">
                <span class="race-eyebrow leaderboard-intro__eyebrow">
                    <span class="leaderboard-intro__stripes" aria-hidden="true"><span></span><span></span><span></span></span>
                    <span data-hall-since>{{ $firstYear }} onwards</span>
                </span>
            </div>

            <h1 class="leaderboard-intro__title">Hall of Fame and Shame</h1>
            <p class="leaderboard-intro__lead">Every season since {{ $firstYear }} added up. An Oofie counts once a season for each driver, however many times he topped it.</p>
        </section>

        <div class="race-sessions">
            <section class="race-session" aria-labelledby="hall-fame" data-hall="fame">
                <div class="race-session__head">
                    <div class="race-session__titles">
                        <span class="race-eyebrow race-eyebrow--small">Fame</span>
                        <h2 id="hall-fame" class="race-session__title">Most glory Oofies</h2>
                    </div>
                </div>

                @if ($fame->isEmpty())
                    <p class="race-session__empty">No glory Oofies yet.</p>
                @else
                    <x-history.ranking :rows="$fame" unit="Oofie" />
                @endif
            </section>

            <section class="race-session" aria-labelledby="hall-fame-stamps" data-hall="fame-stamps">
                <div class="race-session__head">
                    <div class="race-session__titles">
                        <span class="race-eyebrow race-eyebrow--small">Fame</span>
                        <h2 id="hall-fame-stamps" class="race-session__title">Most glory stamps</h2>
                    </div>
                </div>

                @if ($fameStamps->isEmpty())
                    <p class="race-session__empty">No glory stamps yet.</p>
                @else
                    <x-history.ranking :rows="$fameStamps" unit="stamp" />
                @endif
            </section>

            <section class="race-session" aria-labelledby="hall-fame-rarest" data-hall="fame-rarest">
                <div class="race-session__head">
                    <div class="race-session__titles">
                        <span class="race-eyebrow race-eyebrow--small">Fame · earned {{ $rareAtMost }} times or fewer</span>
                        <h2 id="hall-fame-rarest" class="race-session__title">The rarest glory stamps</h2>
                    </div>
                    <span class="race-session__count">{{ $fameRarest->count() }} {{ Str::plural('stamp', $fameRarest->count()) }}</span>
                </div>

                @if ($fameRarest->isEmpty())
                    <p class="race-session__empty">No glory stamp is that rare yet.</p>
                @else
                    <x-history.rare-stamps :stamps="$fameRarest" />
                @endif
            </section>

            <section class="race-session" aria-labelledby="hall-shame-oofies" data-hall="shame-oofies">
                <div class="race-session__head">
                    <div class="race-session__titles">
                        <span class="race-eyebrow race-eyebrow--small">Shame</span>
                        <h2 id="hall-shame-oofies" class="race-session__title">Most OOF Oofies</h2>
                    </div>
                </div>

                @if ($shameOofies->isEmpty())
                    <p class="race-session__empty">No OOF Oofies yet.</p>
                @else
                    <x-history.ranking :rows="$shameOofies" unit="Oofie" />
                @endif
            </section>

            <section class="race-session" aria-labelledby="hall-shame-stamps" data-hall="shame-stamps">
                <div class="race-session__head">
                    <div class="race-session__titles">
                        <span class="race-eyebrow race-eyebrow--small">Shame</span>
                        <h2 id="hall-shame-stamps" class="race-session__title">Most OOF stamps</h2>
                    </div>
                </div>

                @if ($shameStamps->isEmpty())
                    <p class="race-session__empty">No OOF stamps yet.</p>
                @else
                    <x-history.ranking :rows="$shameStamps" unit="stamp" />
                @endif
            </section>

            <section class="race-session" aria-labelledby="hall-rarest" data-hall="rarest">
                <div class="race-session__head">
                    <div class="race-session__titles">
                        <span class="race-eyebrow race-eyebrow--small">Shame · earned {{ $rareAtMost }} times or fewer</span>
                        <h2 id="hall-rarest" class="race-session__title">The rarest OOF stamps</h2>
                    </div>
                    <span class="race-session__count">{{ $rarest->count() }} {{ Str::plural('stamp', $rarest->count()) }}</span>
                </div>

                @if ($rarest->isEmpty())
                    <p class="race-session__empty">No stamp is that rare yet.</p>
                @else
                    <x-history.rare-stamps :stamps="$rarest" />
                @endif
            </section>

            <section class="race-session" aria-labelledby="hall-champions" data-hall="champions">
                <div class="race-session__head">
                    <div class="race-session__titles">
                        <span class="race-eyebrow race-eyebrow--small">The OOFscore</span>
                        <h2 id="hall-champions" class="race-session__title">Champions by season</h2>
                    </div>
                </div>

                <div class="race-section-head">
                @if ($champions->isEmpty())
                    <p class="race-session__empty">No OOFscore Champion yet.</p>
                @else
                    <ul class="stamp-sheet__earnings">
                        @foreach ($champions as $season)
                            @if ($season['locked'])
                                <li class="stamp-sheet__earning stamp-sheet__earning--plain" data-champion-season="{{ $season['year'] }}">
                                    <span class="stamp-sheet__who">{{ $season['year'] }}</span>
                                    <span class="stamp-sheet__when">{{ config('oofies.locked.locked') }}</span>
                                </li>
                            @else
                                @foreach ($season['winners'] as $winner)
                                    <li class="stamp-sheet__earning" data-champion-season="{{ $season['year'] }}">
                                        <x-headshot :earner="$winner->earner" size="sm" />
                                        @if ($winner->earner->url)
                                            <x-nickname as="a" :name="$winner->earner->label" href="{{ $winner->earner->url }}" class="stamp-sheet__who" />
                                        @else
                                            <x-nickname :name="$winner->earner->label" class="stamp-sheet__who" />
                                        @endif
                                        <x-team-label :name="$winner->earner->teamPunName" />
                                        <span class="stamp-sheet__when">{{ \App\Support\Races\SeasonAwardDetail::for($winner->award) }}</span>
                                    </li>
                                @endforeach
                            @endif
                        @endforeach
                    </ul>
                @endif

                @if ($bestSeasons->isNotEmpty())
                    <div data-hall="best-season">
                        @foreach ($bestSeasons as $best)
                            @php($driver = $best['driver'])
                            <div class="leaderboard-mover leaderboard-mover--up" style="--row-colour: {{ $driver->colour() }}">
                                <div class="leaderboard-mover__card">
                                    <x-headshot :earner="$driver->earner" size="xl" class="leaderboard-mover__headshot" />
                                    <div class="leaderboard-mover__who">
                                        <span class="leaderboard-mover__label">Best single season · {{ $best['year'] }}</span>
                                        @if ($driver->url())
                                            <x-nickname as="a" :name="$driver->label()" href="{{ $driver->url() }}" class="nickname-label leaderboard-mover__name" />
                                        @else
                                            <x-nickname :name="$driver->label()" class="nickname-label leaderboard-mover__name" />
                                        @endif
                                        <x-team-label :name="$driver->teamPunName" />
                                    </div>
                                    <span class="leaderboard-mover__places">{{ $best['points'] }}<span class="leaderboard-mover__unit">OOFscore</span></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
                </div>
            </section>
        </div>
    </div>
</x-layouts.site>
