@php
    use App\Enums\LeaderboardSort;
    use App\Support\Leaderboard\Leaderboard;

    $movers = collect([
        ['row' => $climber, 'label' => 'Biggest climber', 'modifier' => 'up'],
        ['row' => $faller, 'label' => 'Biggest faller', 'modifier' => 'down'],
    ])->filter(fn (array $mover): bool => $mover['row'] !== null);
@endphp

<x-layouts.site :title="'Leaderboard '.$year.' · OOF!'" class="leaderboard-page">
    <div class="leaderboard">
        <section class="leaderboard-intro">
            <div class="leaderboard-intro__top">
                <span class="race-eyebrow leaderboard-intro__eyebrow">
                    <span class="leaderboard-intro__stripes" aria-hidden="true"><span></span><span></span><span></span></span>
                    <span><span class="races-eyebrow__long">Leaderboard · </span>{{ $afterRound }}@if ($place)<span class="races-eyebrow__long"> · {{ $place }}</span>@endif</span>
                </span>

                <nav class="season-switcher book-intro__seasons" aria-label="Season">
                    @if ($previousYear)
                        <a href="{{ Leaderboard::url($previousYear, $sort) }}" class="season-switcher__arrow" aria-label="Previous season: {{ $previousYear }}" rel="prev">‹</a>
                    @else
                        <span class="season-switcher__arrow is-disabled" aria-hidden="true">‹</span>
                    @endif
                    <span class="season-switcher__year" aria-current="page">{{ $year }}</span>
                    @if ($nextYear)
                        <a href="{{ Leaderboard::url($nextYear, $sort) }}" class="season-switcher__arrow" aria-label="Next season: {{ $nextYear }}" rel="next">›</a>
                    @else
                        <span class="season-switcher__arrow is-disabled" aria-hidden="true">›</span>
                    @endif
                </nav>
            </div>

            <h1 class="leaderboard-intro__title">{{ $text['headline'] }}</h1>
            <p class="leaderboard-intro__lead">@if (! $board->hasStarted() && ($text['before_start'] ?? null)){{ $text['before_start'] }} @endif{{ $text['intro'] }}</p>
        </section>

        @if ($rows->isEmpty())
            <p class="races-empty leaderboard-empty">The {{ $year }} line-up isn’t in yet.</p>
        @else
            <x-leaderboard.podium :board="$board" eager />

            <section id="standings" class="leaderboard-standings" aria-labelledby="leaderboard-standings-title">
                <h2 id="leaderboard-standings-title" class="sr-only">Standings, sorted by {{ $sort->label() }}</h2>

                <nav class="leaderboard-tabs" aria-label="Sort by">
                    <span class="leaderboard-tabs__label" aria-hidden="true">Sort by</span>
                    @foreach (LeaderboardSort::cases() as $tab)
                        <a
                            href="{{ Leaderboard::url($year, $tab) }}#standings"
                            @class(['leaderboard-tabs__tab', 'is-active' => $tab === $sort])
                            @if ($tab === $sort) aria-current="true" @endif
                        >{{ $tab->label() }}</a>
                    @endforeach
                </nav>

                <x-leaderboard.table :rows="$rows" :sort="$sort" />
            </section>

            @if ($movers->isNotEmpty())
                <section class="leaderboard-movers" aria-label="Since the previous round">
                    @foreach ($movers as $mover)
                        @php($driver = $mover['row']->driver)
                        @php($places = abs($mover['row']->change))
                        <div class="leaderboard-mover leaderboard-mover--{{ $mover['modifier'] }}" style="--row-colour: {{ $driver->colour() }}">
                            <div class="leaderboard-mover__card">
                                <x-headshot :earner="$driver->earner" size="xl" class="leaderboard-mover__headshot" />
                                <div class="leaderboard-mover__who">
                                    @if ($driver->url())
                                        <a href="{{ $driver->url() }}" class="nickname-label leaderboard-mover__name">{{ $driver->label() }}</a>
                                    @else
                                        <span class="nickname-label leaderboard-mover__name">{{ $driver->label() }}</span>
                                    @endif
                                    <span class="leaderboard-mover__label">{{ $mover['label'] }}</span>
                                </div>
                                <span class="leaderboard-mover__places">
                                    <span aria-hidden="true">{{ $mover['modifier'] === 'up' ? '▲' : '▼' }}</span>{{ $places }} <span class="leaderboard-mover__unit">{{ Str::plural('place', $places) }}</span><span class="sr-only"> {{ $mover['modifier'] === 'up' ? 'gained' : 'lost' }}</span>
                                </span>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endif
        @endif
    </div>
</x-layouts.site>
