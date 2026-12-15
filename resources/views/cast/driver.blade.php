@php
    use App\Support\Cast\TrophyCabinet;
    use App\Support\Races\TrackTime;

    $label = $cast->label();
    $formatPoints = fn (float $points): string => rtrim(rtrim(number_format($points, 2, '.', ''), '0'), '.');
    $seasonUrl = fn (int $seasonYear): string => route('cast.driver', ['slug' => $slug, 'year' => $seasonYear]);
    $sortUrl = fn (string $sort): string => route('cast.driver', ['slug' => $slug, 'year' => $year]).($sort === TrophyCabinet::SORT_TIER ? '?sort=tier' : '').'#cabinet';
    $shelfLabels = ['oof' => 'oof', 'glory' => 'glory', 'safety_car' => 'Safety Car'];
    $wideShelf = max(1, $perShelf);
    $narrowShelf = max(1, intdiv($perShelf, 2));
    $relationLabel = fn (array $card): string => match ($card['relation']) {
        'teammate' => 'Teammate'.($card['position'] ? ' · P'.$card['position'] : ''),
        'ahead' => ($card['position'] ? 'P'.$card['position'].' · ' : '').'Right ahead',
        'behind' => ($card['position'] ? 'P'.$card['position'].' · ' : '').'Right behind',
        default => 'On the grid',
    };
@endphp

<x-layouts.site :title="$label.' · '.$year.' · OOF!'" class="cast-page">
    <div class="driver">
        <nav class="driver-top" aria-label="Driver">
            <a href="{{ route('cast') }}" class="driver-top__back">← All cast</a>

            <div class="season-switcher" aria-label="Season" role="navigation">
                @if ($previousYear)
                    <a href="{{ $seasonUrl($previousYear) }}" class="season-switcher__arrow" aria-label="Previous season: {{ $previousYear }}" rel="prev">‹</a>
                @else
                    <span class="season-switcher__arrow is-disabled" aria-hidden="true">‹</span>
                @endif
                <span class="season-switcher__label">Season</span>
                <span class="season-switcher__year" aria-current="page">{{ $year }}</span>
                @if ($nextYear)
                    <a href="{{ $seasonUrl($nextYear) }}" class="season-switcher__arrow" aria-label="Next season: {{ $nextYear }}" rel="next">›</a>
                @else
                    <span class="season-switcher__arrow is-disabled" aria-hidden="true">›</span>
                @endif
            </div>
        </nav>

        {{-- Hero --}}
        <section class="driver-hero">
            <x-cast-plate :driver="$cast" size="lg" eager class="driver-hero__plate" />

            <div class="driver-hero__text">
                <span class="race-eyebrow">Driver · {{ $afterRound ? 'after round '.$afterRound->round_number : $year.' · before round 1' }}</span>
                <h1 class="driver-hero__title">{{ $label }}</h1>
                @if ($motto)
                    <p class="driver-hero__motto">“{{ $motto }}”</p>
                @endif

                <div class="driver-scores">
                    <div class="driver-score" data-driver-leaderboard>
                        <span class="driver-score__label">Leaderboard</span>
                        @if ($afterRound && $position)
                            <span class="driver-score__line">
                                <span class="driver-score__value">P{{ $position }}</span>
                                @if ($previousPosition && $previousPosition !== $position)
                                    <span @class(['driver-score__move', 'driver-score__move--up' => $previousPosition > $position, 'driver-score__move--down' => $previousPosition < $position]) aria-hidden="true">{{ $previousPosition > $position ? '▲' : '▼' }}</span>
                                @endif
                            </span>
                            <span class="driver-score__note">
                                @if ($previousPosition === null)
                                    after {{ $afterPlace }}
                                @elseif ($previousPosition === $position)
                                    same as last weekend
                                @else
                                    {{ $previousPosition > $position ? 'up' : 'down' }} from P{{ $previousPosition }} last weekend
                                @endif
                            </span>
                        @else
                            <span class="driver-score__line"><span class="driver-score__value">–</span></span>
                            <span class="driver-score__note">starts on zero</span>
                        @endif
                    </div>

                    <div class="driver-score" data-driver-oofscore>
                        <span class="driver-score__label">OOFscore</span>
                        <span class="driver-score__line"><span class="driver-score__value driver-score__value--red">{{ $formatPoints($points) }}</span></span>
                        @if ($afterRound && $gained > 0)
                            <span class="driver-score__note">+{{ $formatPoints($gained) }} in {{ $afterPlace }}</span>
                        @elseif (! $afterRound)
                            <span class="driver-score__note">starts on zero</span>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- The trophy cabinet --}}
        <section id="cabinet" class="driver-cabinet" aria-labelledby="driver-cabinet-title">
            <div class="driver-section-head">
                <div class="race-section-head">
                    <span class="race-eyebrow">{{ $year }} · {{ $label }}</span>
                    <h2 id="driver-cabinet-title" class="driver-heading">The trophy cabinet</h2>
                </div>
                @unless ($cabinet->isEmpty())
                    <nav class="cabinet-sort" aria-label="Sort the cabinet">
                        <a href="{{ $sortUrl(TrophyCabinet::SORT_EARNED) }}" @class(['cabinet-sort__option', 'is-active' => $cabinet->sort === TrophyCabinet::SORT_EARNED]) @if ($cabinet->sort === TrophyCabinet::SORT_EARNED) aria-current="true" @endif>In order earned</a>
                        <a href="{{ $sortUrl(TrophyCabinet::SORT_TIER) }}" @class(['cabinet-sort__option', 'is-active' => $cabinet->sort === TrophyCabinet::SORT_TIER]) @if ($cabinet->sort === TrophyCabinet::SORT_TIER) aria-current="true" @endif>By tier</a>
                    </nav>
                @endunless
            </div>

            <div class="cabinet">
                @if ($cabinet->isEmpty())
                    <p class="cabinet__empty">shelf space available</p>
                @else
                    @foreach (['glory' => $cabinet->glory, 'oof' => $cabinet->oof] as $kind => $stands)
                        @continue($stands->isEmpty())
                        <div class="cabinet-section cabinet-section--{{ $kind }}" data-cabinet-section="{{ $kind }}">
                            <h3 class="cabinet-section__title">{{ $kind === 'glory' ? 'Glory shelf' : 'OOF cabinet' }} · {{ $kind === 'glory' ? $cabinet->gloryCount() : $cabinet->oofCount() }}</h3>
                            @foreach (['wide' => $wideShelf, 'narrow' => $narrowShelf] as $width => $perRow)
                                <div class="cabinet-shelves cabinet-shelves--{{ $width }}" @if ($width === 'narrow') aria-hidden="true" @endif>
                                    @foreach (TrophyCabinet::shelves($stands, $perRow) as $shelf)
                                        <ul class="cabinet-shelf" style="--stands: {{ $perRow }}" data-cabinet-shelf>
                                            @foreach ($shelf as $stand)
                                                <li class="cabinet-stand" data-cabinet-stand="{{ $stand->achievement->key }}">
                                                    <button type="button" class="cabinet-stand__button" data-stamp-open="{{ $stand->templateId() }}" @if ($width === 'narrow') tabindex="-1" @endif aria-label="{{ $stand->stamp['locked'] ? 'Locked stamp' : $stand->stamp['name'] }}, {{ $stand->count() }}×">
                                                        <span class="cabinet-stand__stamp">
                                                            <x-stamp :stamp="$stand->stamp" size="md" />
                                                            @if ($stand->count() > 1)
                                                                <span class="cabinet-stand__count">×{{ $stand->count() }}</span>
                                                            @endif
                                                            @if ($stand->isNew)
                                                                <span class="cabinet-stand__new">new</span>
                                                            @endif
                                                        </span>
                                                        <span class="cabinet-stand__foot" aria-hidden="true"></span>
                                                        <span class="cabinet-stand__label">{{ $stand->stamp['locked'] ? 'Locked' : $stand->stamp['name'] }}</span>
                                                    </button>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                @endif
            </div>

            <a href="{{ $stampBookUrl }}" class="race-link driver-cabinet__missing">See what's missing →</a>

            @foreach ($season->stamps as $stand)
                <x-stamp-overlay.driver-entry :stamp="$stand" :driver-label="$label" />
            @endforeach
        </section>

        {{-- Season timeline --}}
        <section class="driver-timeline" aria-labelledby="driver-timeline-title">
            <div class="race-section-head">
                <span class="race-eyebrow">{{ $year }} · Round by round</span>
                <h2 id="driver-timeline-title" class="driver-heading">Season timeline</h2>
            </div>

            <ol class="timeline">
                @foreach ($season->rows as $row)
                    <li @class(['timeline-row', 'timeline-row--absent' => ! $row['raced']]) data-timeline-round="{{ $row['round']->round_number }}">
                        <x-roundel :number="$row['round']->round_number" :size="$row['raced'] ? 'md' : 'sm'" :muted="! $row['raced']" class="timeline-row__round" />
                        <span class="timeline-row__where">
                            <span class="timeline-row__place">{{ TrackTime::place($row['round']) }}</span>
                            @if ($row['raced'])
                                <span class="timeline-row__date">{{ $row['round']->date?->format('j F') }}</span>
                            @endif
                        </span>
                        @if (! $row['raced'])
                            <span class="timeline-row__absent">didn't race</span>
                        @elseif ($row['stamps']->isEmpty())
                            <span class="timeline-row__none">no stamps this weekend</span>
                        @else
                            <ul class="timeline-row__stamps">
                                @foreach ($row['stamps'] as $item)
                                    <li>
                                        <button type="button" class="timeline-chip" data-stamp-open="{{ $item['stamp']->templateId() }}">
                                            <x-stamp :stamp="$item['stamp']->stamp" size="tiny" class="timeline-chip__stamp" />
                                            <span class="timeline-chip__text">
                                                <span class="timeline-chip__name">{{ $item['stamp']->stamp['locked'] ? 'Locked' : $item['stamp']->stamp['name'] }}</span>
                                                <span @class(['timeline-chip__shelf', 'timeline-chip__shelf--glory' => $item['stamp']->stamp['shelf'] === 'glory'])>{{ $shelfLabels[$item['stamp']->stamp['shelf']] ?? '' }}</span>
                                            </span>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ol>

            @if ($season->toCome->isNotEmpty())
                @php($next = $season->toCome->first()->round)
                <p class="timeline-to-come" data-timeline-to-come>
                    <span class="timeline-to-come__count">{{ $season->toCome->count() }} {{ Str::plural('round', $season->toCome->count()) }} to come</span>
                    <span class="timeline-to-come__next">Next: round {{ $next->round_number }} · {{ TrackTime::place($next) }} · {{ $next->date?->format('j F') }}</span>
                </p>
            @endif
        </section>

        {{-- Around this driver --}}
        @if ($around->isNotEmpty())
            <section class="driver-around" aria-labelledby="driver-around-title">
                <div class="driver-section-head">
                    <h2 id="driver-around-title" class="driver-heading">Around {{ $label }}</h2>
                    <a href="{{ route('cast') }}" class="race-link">All cast →</a>
                </div>

                <ul class="around-cards">
                    @foreach ($around as $card)
                        @php($other = $card['cast'])
                        <li class="around-card" style="--plate-colour: {{ $other->colour() }}" data-around="{{ $card['relation'] }}">
                            @if ($other->url())
                                <a href="{{ $other->url() }}" class="around-card__link">
                            @else
                                <div class="around-card__link">
                            @endif
                                <span class="around-card__bar" aria-hidden="true"></span>
                                <span class="around-card__label">{{ $relationLabel($card) }}</span>
                                <span class="around-card__picture">
                                    @if ($other->hidden())
                                        <x-silhouette class="around-card__image" />
                                    @else
                                        <x-art :image="$other->character" :width="480" sizes="(width >= 80rem) 360px, 90vw" :alt="''" class="around-card__image" />
                                    @endif
                                </span>
                                <span class="around-card__name">
                                    <span class="around-card__tape">{{ $other->label() }}</span>
                                    @if ($other->number() !== null)
                                        <x-roundel :number="$other->number()" size="md" />
                                    @endif
                                </span>
                                <span class="around-card__score">
                                    <span class="around-card__score-label">OOFscore</span>
                                    <span class="around-card__points">{{ $formatPoints($card['points']) }}</span>
                                </span>
                            @if ($other->url())
                                </a>
                            @else
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    <x-stamp-overlay />
</x-layouts.site>
