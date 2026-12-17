@php
    use App\Enums\WeekendState;
    use App\Support\Races\TrackTime;
@endphp

{{--
    The home page (HomeController): the top (the outcome of the last race
    or the preview of the next round), the new stamps of the weekend, the
    leaderboard's top 5 and the Stamp Book progress.
--}}
<x-layouts.site title="OOF!" class="home-page">
    <div class="home" data-home>
        @if ($top)
            @php
                $round = $top['round'];
                $weekend = $top['weekend'];
                $place = TrackTime::place($round);
            @endphp
            <section @class(['home-top', 'home-top--preview' => $top['isPreview']]) data-home-top="{{ $top['isPreview'] ? 'preview' : 'outcome' }}">
                <img
                    src="{{ Vite::asset('resources/images/ui/footprints-race-gag.png') }}"
                    alt=""
                    aria-hidden="true"
                    class="race-footprints"
                    width="1665"
                    height="714"
                >

                <div class="home-top__text">
                    <div class="race-hero__overline">
                        <span>Round</span>
                        <x-roundel :number="$round->round_number" size="sm" />
                        <span>
                            @if ($top['isPreview'])
                                {{ $top['state'] === WeekendState::Underway ? 'This weekend' : 'Next up' }} ·
                            @endif
                            {{ $weekend->dateRange() }}
                        </span>
                    </div>

                    <h1 class="race-hero__title home-top__title"><a href="{{ $top['url'] }}">{{ $place }}</a></h1>

                    {{-- The generated headline and intro go here, as on the race page; nothing shows while there is none. --}}
                    @if ($top['story'])
                        <div class="race-story" data-race-story>
                            <p class="race-story__headline">{{ $top['story']['headline'] }}</p>
                            <p class="race-story__intro">{{ $top['story']['intro'] }}</p>
                        </div>
                    @endif

                    @if ($top['headline'])
                        <h2 class="race-hero__facts-headline">{{ $top['headline'] }}</h2>
                    @endif

                    @if ($top['sentence'])
                        <p class="race-hero__facts">{{ $top['sentence'] }}</p>
                    @endif

                    @if ($top['state'] !== WeekendState::Finished)
                        <p class="race-hero__facts race-hero__facts--schedule">
                            Round {{ $round->round_number }} · {{ $weekend->dateRange() }} · lights out
                            <x-local-time :at="$weekend->lightsOutAt()" :round="$round" />
                        </p>
                    @endif
                </div>

                <x-race-photo :round="$round" :backdrop="$top['backdrop']" class="home-top__photo" />

                @if ($top['isPreview'])
                    <div class="home-top__card home-countdown">
                        <x-lights-out :weekend="$weekend" when />
                    </div>
                @elseif ($top['stampOfTheWeekend'])
                    <div class="home-top__card">
                        <x-stamp-of-the-weekend :pick="$top['stampOfTheWeekend']" title-id="home-sotw-title" class="sotw-card--home" />
                    </div>
                @endif
            </section>
        @endif

        @if ($newStamps)
            @php
                $stampsPlace = TrackTime::place($newStamps['round']);
            @endphp
            <section class="home-stamps" aria-labelledby="home-stamps-title" data-home-stamps="{{ $newStamps['isLastTimeOut'] ? 'last-time-out' : 'this-weekend' }}">
                <div class="home-head">
                    <div class="race-section-head">
                        <span class="race-eyebrow home-head__eyebrow">
                            <x-roundel :number="$newStamps['count']" size="sm" />
                            <span>{{ $newStamps['isLastTimeOut'] ? ($newStamps['count'] === 1 ? 'stamp' : 'stamps').' in '.$stampsPlace : 'new in '.$stampsPlace }}</span>
                        </span>
                        <h2 id="home-stamps-title" class="race-heading">{{ $newStamps['isLastTimeOut'] ? 'Last time out' : 'New stamps this weekend' }}</h2>
                    </div>
                    <a href="{{ $book['url'] }}" class="race-link home-head__link">Open the Stamp Book →</a>
                </div>

                @if ($newStamps['cards']->isEmpty())
                    <p class="home-stamps__empty">No stamps yet this weekend.</p>
                @else
                    <div class="home-stamps__scroller">
                        <span class="home-stamps__trail" aria-hidden="true"></span>
                        <ul class="home-stamps__list">
                            @foreach ($newStamps['cards'] as $card)
                                @php
                                    $tile = $card['tile'];
                                    $earners = $tile->earners();
                                    $templateId = 'stamp-home-'.$tile->achievement->key;
                                @endphp
                                <li class="home-stamp">
                                    <button type="button" class="home-stamp__button" data-stamp-open="{{ $templateId }}" aria-label="{{ $tile->locked ? 'Locked stamp' : $tile->achievement->name }}, {{ $tile->count() }}×">
                                        <span class="home-stamp__frame">
                                            <x-stamp :stamp="$card['stamp']" size="md" class="home-stamp__stamp" />
                                            @if ($tile->count() > 1)
                                                <span class="home-stamp__count">×{{ $tile->count() }}</span>
                                            @endif
                                            <x-nickname-label size="sm" class="home-stamp__earner">{{ $earners->first()['earner']->label }}{{ $earners->count() > 1 ? ' +'.($earners->count() - 1) : '' }}</x-nickname-label>
                                        </span>
                                        @if ($tile->locked)
                                            <span class="home-stamp__name home-stamp__name--locked">Locked</span>
                                        @else
                                            <span class="home-stamp__name">{{ $tile->achievement->name }}</span>
                                            <span class="stamp-badges">
                                                @if ($card['stamp']['tier'])
                                                    <span class="stamp-badge stamp-badge--{{ $card['stamp']['tier'] }}">{{ ucfirst($card['stamp']['tier']) }}</span>
                                                @endif
                                                <span class="stamp-badge stamp-badge--shelf-{{ $card['stamp']['shelf'] }}">{{ \App\Enums\AchievementShelf::tryFrom($card['stamp']['shelf'])?->badgeLabel() }}</span>
                                            </span>
                                        @endif
                                    </button>
                                    <x-stamp-overlay.entry :id="$templateId" :stamp="$card['stamp']" :earnings="$tile->earnings" />
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="home-stamps__links">
                    @if ($newStamps['more'] > 0)
                        <a href="{{ $newStamps['url'] }}" class="race-link">{{ $newStamps['more'] }} more {{ $newStamps['more'] === 1 ? 'stamp type' : 'stamp types' }} on the {{ $stampsPlace }} page →</a>
                    @endif
                    <a href="{{ $book['url'] }}" class="race-link home-stamps__more">Open the Stamp Book →</a>
                </div>
            </section>
        @endif

        <section class="home-board" aria-labelledby="home-board-title">
            <div class="home-head">
                <div class="race-section-head">
                    <span class="race-eyebrow">{{ $afterRound }}</span>
                    <h2 id="home-board-title" class="race-heading">Leaderboard</h2>
                </div>
                <a href="{{ $leaderboardUrl }}" class="race-link home-head__link">Full leaderboard →</a>
            </div>

            <x-leaderboard.top :board="$board" :rows="5" :podium="false" compact :more="$leaderboardUrl" class="home-board__top" />
        </section>

        <section class="home-book" aria-label="Stamp Book">
            <div class="home-book__card">
                <p class="home-book__summary">
                    <span class="home-book__count">{{ $book['unlocked'] }}</span>
                    <span>of {{ $book['total'] }} unlocked this season</span>
                </p>
                <a href="{{ $book['url'] }}" class="race-link">Open the Stamp Book →</a>
            </div>
        </section>
    </div>

    <x-stamp-overlay />
</x-layouts.site>
