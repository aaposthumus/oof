@php
    use App\Enums\WeekendState;
    use App\Support\Races\RaceCalendar;
    use App\Support\Races\TrackTime;
@endphp

<x-layouts.site :title="'Races '.$year.' · OOF!'" class="races-page">
    <div class="races">
        <section class="races-intro">
            <img
                src="{{ Vite::asset('resources/images/ui/footprints-race-gag.png') }}"
                alt=""
                aria-hidden="true"
                class="races-footprints"
                width="1665"
                height="714"
            >

            <div class="races-intro__text">
                <span class="races-eyebrow">
                    @if ($total > 0)
                        <span class="races-eyebrow__long">Races · </span>{{ $done }} of {{ $total }} done
                    @else
                        Races · {{ $year }}
                    @endif
                </span>
                @if ($text['headline'])
                    <h1 class="races-intro__title">{{ $text['headline'] }}</h1>
                @else
                    <h1 class="races-intro__title">Races {{ $year }}</h1>
                @endif
                @if ($text['intro'])
                    <p class="races-intro__lead">{{ $text['intro'] }}</p>
                @endif
            </div>

            <nav class="season-switcher" aria-label="Season">
                @if ($previousYear)
                    <a href="{{ RaceCalendar::seasonUrl($previousYear) }}" class="season-switcher__arrow" aria-label="Previous season: {{ $previousYear }}" rel="prev">‹</a>
                @else
                    <span class="season-switcher__arrow is-disabled" aria-hidden="true">‹</span>
                @endif
                <span class="season-switcher__label">Season</span>
                <span class="season-switcher__year" aria-current="page">{{ $year }}</span>
                @if ($nextYear)
                    <a href="{{ RaceCalendar::seasonUrl($nextYear) }}" class="season-switcher__arrow" aria-label="Next season: {{ $nextYear }}" rel="next">›</a>
                @else
                    <span class="season-switcher__arrow is-disabled" aria-hidden="true">›</span>
                @endif
            </nav>
        </section>

        @if ($top)
            @php($weekend = $top['weekend'])
            @php($round = $weekend->round)

            <section class="races-top" aria-label="{{ $top['state'] === WeekendState::Underway ? 'This weekend' : 'Next up' }}" data-races-top="{{ $top['state']->value }}">
                @if ($top['state'] === WeekendState::Underway)
                    <div class="top-card top-card--weekend">
                        <span class="top-card__flag">This weekend · {{ TrackTime::place($round) }}</span>
                        <x-roundel :number="$round->round_number" size="xl" class="top-card__roundel" />
                        <div class="top-card__main">
                            <h2 class="top-card__name"><a href="{{ $top['url'] }}">{{ TrackTime::place($round) }}</a></h2>
                            <ul class="top-card__chips">
                                @foreach ($top['chips'] as $chip)
                                    <li class="top-chip top-chip--{{ $chip['state'] }}">{{ $chip['label'] }}</li>
                                @endforeach
                            </ul>
                            @if ($top['nextUp'])
                                <p class="top-card__next">{{ $top['nextUp'] }}</p>
                            @endif
                        </div>
                        <div class="top-card__count">
                            <span class="top-card__count-value">{{ $top['stampsSoFar'] }}</span>
                            <span class="top-card__count-label">{{ $top['stampsSoFar'] === 1 ? 'stamp' : 'stamps' }} so far</span>
                        </div>
                        <a href="{{ $top['url'] }}" class="top-card__button">Open the race page →</a>
                    </div>
                @else
                    <div class="top-card top-card--next">
                        <span class="top-card__flag">Next up</span>
                        <x-roundel :number="$round->round_number" size="xl" class="top-card__roundel" />
                        <div class="top-card__main">
                            <h2 class="top-card__name"><a href="{{ $top['url'] }}">{{ TrackTime::place($round) }}</a></h2>
                            <p class="top-card__meta">
                                <span class="top-card__meta-round">Round {{ $round->round_number }} · </span>{{ $weekend->dateRange() }} · lights out
                                <x-local-time :at="$weekend->lightsOutAt()" :round="$round" />
                            </p>
                        </div>
                        <div class="lights-out" data-lights-out="{{ $weekend->lightsOutAt()->toIso8601ZuluString() }}">
                            <span class="lights-out__title" data-lights-out-title>Lights out in</span>
                            @php($left = max(0, now()->diffInSeconds($weekend->lightsOutAt(), false)))
                            <div class="lights-out__tiles" data-lights-out-tiles>
                                @foreach (['days' => intdiv((int) $left, 86400), 'hours' => intdiv((int) $left % 86400, 3600), 'min' => intdiv((int) $left % 3600, 60), 'sec' => (int) $left % 60] as $unit => $value)
                                    <div class="lights-out__tile">
                                        <span class="lights-out__value" data-lights-out-{{ $unit }}>{{ str_pad((string) $value, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span class="lights-out__unit">{{ $unit }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </section>
        @elseif ($total === 0)
            <section class="races-top">
                <p class="races-empty">The {{ $year }} calendar isn't in yet. Check back soon.</p>
            </section>
        @endif

        @if ($finished->isNotEmpty())
            <section class="races-finished" aria-labelledby="races-finished-title">
                <div class="races-heading">
                    <h2 id="races-finished-title" class="races-heading__title">Finished</h2>
                    <span class="races-heading__meta">
                        <span class="races-heading__rounds">{{ $finished->count() === 1 ? 'round '.$finished->first()['weekend']->round->round_number : 'rounds '.$finished->last()['weekend']->round->round_number.' to '.$finished->first()['weekend']->round->round_number }} · </span>{{ $finishedStamps }} {{ $finishedStamps === 1 ? 'stamp' : 'stamps' }}
                    </span>
                </div>

                <div class="polaroids-wrap">
                <div class="polaroids__trail" aria-hidden="true"></div>
                <ol class="polaroids">
                    @foreach ($finished as $card)
                        @php($round = $card['weekend']->round)
                        <li class="polaroid-item">
                            <a href="{{ $card['url'] }}" class="polaroid">
                                <span class="polaroid__paper">
                                    <span class="polaroid__photo">
                                        <x-art :image="$card['backdrop']" :width="480" sizes="(width >= 80rem) 280px, 45vw" class="polaroid__image" />
                                    </span>
                                    <span class="polaroid__caption">
                                        <x-roundel :number="$round->round_number" size="md" class="polaroid__roundel" />
                                        <span class="polaroid__text">
                                            <span class="polaroid__name">{{ TrackTime::place($round) }}</span>
                                            <span class="polaroid__meta">{{ TrackTime::local($round, $card['weekend']->lightsOutAt())->format('j M') }} · <strong>{{ $card['stamps'] }}</strong> {{ $card['stamps'] === 1 ? 'stamp' : 'stamps' }}</span>
                                        </span>
                                    </span>
                                </span>
                                <x-tape size="small" />
                                @if ($card['stamp'])
                                    <span class="polaroid__stamp" title="{{ $card['stamp']['locked'] ? 'Stamp of the weekend: locked' : 'Stamp of the weekend: '.$card['stamp']['name'] }}">
                                        <x-stamp :stamp="$card['stamp']" size="tiny" />
                                    </span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ol>
                </div>
            </section>
        @endif

        @if ($stillToCome->isNotEmpty())
            <section class="races-to-come" aria-labelledby="races-to-come-title">
                <div class="races-heading races-heading--quiet">
                    <h2 id="races-to-come-title" class="races-heading__title">Still to come</h2>
                    <span class="races-heading__meta races-heading__rounds">{{ $stillToCome->count() === 1 ? 'round '.$stillToCome->first()->round->round_number : 'rounds '.$stillToCome->first()->round->round_number.' to '.$stillToCome->last()->round->round_number }}</span>
                </div>

                <ol class="to-come">
                    @foreach ($stillToCome as $weekend)
                        <li class="to-come__card" data-round="{{ $weekend->round->round_number }}">
                            <x-roundel :number="$weekend->round->round_number" size="sm" muted />
                            <span class="to-come__name">{{ TrackTime::place($weekend->round) }}</span>
                            <span class="to-come__date">{{ TrackTime::local($weekend->round, $weekend->lightsOutAt())->format('j M') }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </div>
</x-layouts.site>
