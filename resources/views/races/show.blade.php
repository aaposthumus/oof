@php
    use App\Enums\WeekendState;
    use App\Support\Races\RaceCalendar;
    use App\Support\Races\TrackTime;

    $place = TrackTime::place($round);
@endphp

<x-layouts.site :title="$round->name.' '.$round->season->year.' · OOF!'" class="race-page">
    <div class="race">
        {{-- Hero --}}
        <section class="race-hero">
            <img
                src="{{ Vite::asset('resources/images/ui/footprints-race-gag.png') }}"
                alt=""
                aria-hidden="true"
                class="race-footprints"
                width="1665"
                height="714"
            >

            <nav class="race-nav" aria-label="Rounds">
                @if ($previous)
                    <a href="{{ RaceCalendar::roundUrl($previous) }}" class="race-nav__link race-nav__link--previous" rel="prev">
                        <span class="race-nav__arrow" aria-hidden="true">←</span>
                        <span><span class="race-nav__round"><span class="race-nav__long">Round </span><span class="race-nav__short">R</span>{{ $previous->round_number }}</span><span class="race-nav__long"> ·</span> {{ TrackTime::place($previous) }}</span>
                    </a>
                @else
                    <a href="{{ RaceCalendar::seasonUrl($round->season->year) }}" class="race-nav__link race-nav__link--previous">
                        <span class="race-nav__arrow" aria-hidden="true">←</span>
                        <span>All races {{ $round->season->year }}</span>
                    </a>
                @endif

                @if ($next)
                    <a href="{{ RaceCalendar::roundUrl($next) }}" class="race-nav__link race-nav__link--next" rel="next">
                        <span><span class="race-nav__round"><span class="race-nav__long">Round </span><span class="race-nav__short">R</span>{{ $next->round_number }}</span><span class="race-nav__long"> ·</span> {{ TrackTime::place($next) }}</span>
                        <span class="race-nav__arrow" aria-hidden="true">→</span>
                    </a>
                @endif
            </nav>

            <div class="race-hero__grid">
                <div class="race-hero__text">
                    <div class="race-hero__overline">
                        <span>Round</span>
                        <x-roundel :number="$round->round_number" size="sm" />
                        <span>{{ $weekend->dateRange() }}</span>
                    </div>

                    <h1 class="race-hero__title">{{ $place }}</h1>

                    {{-- The generated headline and intro (RaceStory) take the place of the facts line, in its style; without one the facts show. --}}
                    @if ($story)
                        <h2 class="race-hero__facts-headline" data-race-story>{{ $story['headline'] }}</h2>
                        <p class="race-hero__facts">{{ $story['intro'] }}</p>
                    @else
                        @if ($headline)
                            <h2 class="race-hero__facts-headline">{{ $headline }}</h2>
                        @endif

                        @if ($sentence)
                            <p class="race-hero__facts">{{ $sentence }}</p>
                        @endif
                    @endif

                    @if ($state !== WeekendState::Finished)
                        <p class="race-hero__facts race-hero__facts--schedule">
                            Round {{ $round->round_number }} · {{ $weekend->dateRange() }} · lights out
                            <x-local-time :at="$weekend->lightsOutAt()" :round="$round" />
                        </p>
                    @endif
                </div>

                <x-race-photo :round="$round" :backdrop="$backdrop" />
            </div>
        </section>

        {{-- The track and the flag-waver, side by side --}}
        <section class="race-scene">
            <div class="race-track">
                <div class="race-section-head">
                    <span class="race-eyebrow">{{ $round->circuit?->publicName() }}</span>
                    <h2 class="race-heading">The track</h2>
                </div>
                <div class="race-track__frame">
                    <x-tape size="medium" />
                    <span class="race-track__picture">
                        <x-art :image="$diorama" :width="800" sizes="(width >= 80rem) 560px, 90vw" class="race-track__image" />
                    </span>
                </div>
            </div>

            <div class="race-flag">
                <div class="race-section-head">
                    <span class="race-eyebrow">Chequered flag · {{ $place }}</span>
                    <h2 class="race-heading">The flag-waver</h2>
                </div>

                <div class="race-flag__card">
                    <x-tape size="medium" />
                    <x-flag-waver-curtain :image="$flagWaver['image']" :shadow="$flagWaver['shadow']" :revealed="$flagWaver['revealed']" />
                </div>

                <div class="race-flag__text">
                    @if ($flagWaver['revealed'])
                        @if ($flagWaver['name'])
                            <x-nickname-label size="lg">{{ $flagWaver['name'] }}</x-nickname-label>
                        @endif
                        <p>Waved the chequered flag at the end of the race.</p>
                    @else
                        <p>Revealed after the race. Lights out <x-local-time :at="$weekend->lightsOutAt()" :round="$round" format="long" />.</p>
                    @endif
                </div>
            </div>
        </section>

        {{-- Stamp of the weekend --}}
        @if ($stampOfTheWeekend)
            <section class="race-sotw" aria-labelledby="race-sotw-title">
                <x-stamp-of-the-weekend :pick="$stampOfTheWeekend" />
            </section>
        @endif

        {{-- The weekend by session --}}
        <div class="race-sessions">
            @foreach ($groups as $group)
                <section class="race-session" aria-labelledby="race-session-{{ $group['group']->value }}">
                    <div class="race-session__head">
                        <div class="race-session__titles">
                            <span class="race-eyebrow race-eyebrow--small">{{ $group['eyebrow'] }}</span>
                            <h2 id="race-session-{{ $group['group']->value }}" class="race-session__title">{{ $group['group']->label() }}</h2>
                        </div>
                        <span class="race-session__count">{{ $group['count'] }} {{ $group['count'] === 1 ? 'stamp' : 'stamps' }}</span>
                    </div>

                    @if ($group['tiles']->isEmpty())
                        <p class="race-session__empty">{{ $group['ended'] ? 'No stamps in this session.' : 'Still to come.' }}</p>
                    @else
                        <ul class="stamp-tiles">
                            @foreach ($group['tiles'] as $entry)
                                @php($tile = $entry['tile'])
                                @php($templateId = 'stamp-'.$group['group']->value.'-'.$tile->achievement->key)
                                <li class="stamp-tile">
                                    <button type="button" class="stamp-tile__button" data-stamp-open="{{ $templateId }}" aria-label="{{ $tile->locked ? 'Locked stamp' : $tile->achievement->name }}, {{ $tile->count() }}×">
                                        <span class="stamp-tile__head">
                                            <x-stamp :stamp="$entry['stamp']" size="sm" class="stamp-tile__stamp" />
                                            <span class="stamp-tile__titles">
                                                @if ($tile->locked)
                                                    <span class="stamp-tile__name stamp-tile__name--locked">Locked</span>
                                                @else
                                                    <span class="stamp-tile__name">{{ $tile->achievement->name }}</span>
                                                @endif
                                                @if ($tile->count() > 1)
                                                    <span class="stamp-tile__total">×{{ $tile->count() }}</span>
                                                @endif
                                            </span>
                                        </span>
                                        <span class="stamp-tile__earners">
                                            @foreach ($tile->shownEarners() as $row)
                                                <span class="stamp-tile__earner">
                                                    <x-headshot :earner="$row['earner']" size="md" :times="$row['times']" />
                                                    <x-nickname :name="$row['earner']->label" class="nickname-label nickname-label--sm" />
                                                </span>
                                            @endforeach
                                            @if ($tile->hiddenEarnerCount() > 0)
                                                <span class="stamp-tile__more">+{{ $tile->hiddenEarnerCount() }}</span>
                                            @endif
                                        </span>
                                    </button>
                                    <x-stamp-overlay.entry :id="$templateId" :stamp="$entry['stamp']" :earnings="$tile->earnings" />
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>

        {{-- Weekend leaderboard --}}
        @if ($leaderboard->isNotEmpty())
            @php($best = $leaderboard->first()['points'])
            <section class="race-leaderboard" aria-labelledby="race-leaderboard-title">
                <div class="race-leaderboard__head">
                    <div class="race-section-head">
                        <span class="race-eyebrow">OOFscore gained in {{ $place }}</span>
                        <h2 id="race-leaderboard-title" class="race-heading">Weekend leaderboard</h2>
                    </div>
                    <a href="{{ $leaderboardUrl }}" class="race-link race-leaderboard__link">Season leaderboard →</a>
                </div>

                <ol class="leader-rows">
                    @foreach ($leaderboard as $row)
                        <li class="leader-row" style="--leader-colour: {{ $row['earner']->colour }}">
                            <x-roundel :number="$loop->iteration" size="md" :gold="$loop->first" class="leader-row__rank" />
                            <x-headshot :earner="$row['earner']" size="md" class="leader-row__headshot" />
                            <span class="leader-row__who">
                                <span class="leader-row__name-line">
                                    @if ($row['earner']->url)
                                        <x-nickname as="a" :name="$row['earner']->label" href="{{ $row['earner']->url }}" class="leader-row__name" />
                                    @else
                                        <x-nickname :name="$row['earner']->label" class="leader-row__name" />
                                    @endif
                                    @if ($row['earner']->number !== null && $row['earner']->headshot->exists())
                                        <x-roundel :number="$row['earner']->number" size="xs" class="leader-row__number" />
                                    @endif
                                </span>
                                <x-team-label :name="$row['earner']->teamPunName" />
                            </span>
                            <span class="leader-row__bar" aria-hidden="true"><span style="width: {{ $best > 0 ? round($row['points'] / $best * 100) : 0 }}%"></span></span>
                            <span class="leader-row__points">+{{ $row['points'] }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </div>

    <x-stamp-overlay />
</x-layouts.site>
