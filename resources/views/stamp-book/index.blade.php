@php
    use App\Support\StampBook\BookPage;
    use App\Support\StampBook\StampBook;

    $selectedId = $selected?->driver->id;
    $unlockedTotal = $book->unlocked();
@endphp

<x-layouts.site :title="'Stamp Book '.$year.' · OOF!'" class="stamp-book-page">
    <div class="stamp-book">
        <section class="book-intro">
            <div class="book-intro__top">
                <span class="race-eyebrow">{{ $overline }}</span>

                <nav class="season-switcher book-intro__seasons" aria-label="Season">
                    @if ($previousYear)
                        <a href="{{ StampBook::url($previousYear, $driverSlug) }}" class="season-switcher__arrow" aria-label="Previous season: {{ $previousYear }}" rel="prev">‹</a>
                    @else
                        <span class="season-switcher__arrow is-disabled" aria-hidden="true">‹</span>
                    @endif
                    <span class="season-switcher__year" aria-current="page">{{ $year }}</span>
                    @if ($nextYear)
                        <a href="{{ StampBook::url($nextYear, $driverSlug) }}" class="season-switcher__arrow" aria-label="Next season: {{ $nextYear }}" rel="next">›</a>
                    @else
                        <span class="season-switcher__arrow is-disabled" aria-hidden="true">›</span>
                    @endif
                </nav>
            </div>

            <div class="book-intro__main">
                <div class="book-intro__text">
                    <h1 class="book-intro__title">{{ $text['headline'] }}</h1>
                    <p class="book-intro__lead">{{ $text['intro'] }}</p>
                </div>

                <div class="book-summary" data-book-summary>
                    <p class="book-summary__total">
                        <span class="book-summary__count">{{ $unlockedTotal }}</span>
                        <span class="book-summary__of">of {{ $book->total() }} unlocked{{ $isArchive ? '' : ' this season' }}</span>
                    </p>
                    <ul class="book-summary__sections">
                        @foreach ($summary as $section)
                            <li class="book-summary__section">
                                <span class="book-summary__label">{{ $section['label'] }}</span>
                                <span class="book-summary__value">{{ $section['unlocked'] }} of {{ $section['total'] }}</span>
                                <span class="book-summary__bar" aria-hidden="true"><span style="width: {{ $section['total'] > 0 ? round($section['unlocked'] / $section['total'] * 100) : 0 }}%"></span></span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        <section class="book-filter" aria-label="Show stamps of">
            <span class="book-filter__label" aria-hidden="true">Show stamps of</span>
            <div class="book-filter__controls">
                <details class="book-picker" data-book-picker>
                    <summary @class(['book-picker__button', 'book-picker__button--driver' => $selected])>
                        @if ($selected)
                            <x-headshot :earner="$selected->earner" size="xs" class="book-picker__headshot" />
                        @endif
                        @if ($selected)
                            <x-nickname :name="$selected->label()" class="book-picker__current" />
                        @else
                            <span class="book-picker__current">All drivers</span>
                        @endif
                        <span class="book-picker__caret" aria-hidden="true">▼</span>
                    </summary>
                    <ul class="book-picker__list">
                        <li>
                            <a href="{{ StampBook::url($year) }}" class="book-picker__option" @if (! $selected) aria-current="true" @endif>All drivers</a>
                        </li>
                        @foreach ($picker as $driver)
                            <li>
                                <a href="{{ StampBook::url($year, $driver->driver->castSlug()) }}" class="book-picker__option" @if ($driver->driver->id === $selectedId) aria-current="true" @endif>
                                    <x-headshot :earner="$driver->earner" size="xs" />
                                    <x-nickname :name="$driver->label()" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </details>

                @if ($selected)
                    <a href="{{ StampBook::url($year) }}" class="book-filter__clear">Clear</a>
                @endif
            </div>

            @if ($selected)
                <p class="book-legend">
                    <span class="book-legend__item"><span class="book-legend__swatch" aria-hidden="true"></span><span>earned by <x-nickname :name="$selected->label()" /></span></span>
                    <span class="book-legend__item"><span class="book-legend__swatch book-legend__swatch--others" aria-hidden="true"></span>earned by others</span>
                </p>
            @endif
        </section>

        <section class="book" aria-label="The stamp book">
            @foreach ($spreads as $spread)
                <div class="book-spread">
                    @foreach ($spread as $page)
                        <article @class(['book-page', 'book-page--left' => $loop->first, 'book-page--right' => ! $loop->first]) aria-labelledby="book-page-{{ $page->number }}" data-book-page="{{ $page->number }}">
                            <div class="book-page__paper">
                                <header class="book-page__head">
                                    <h2 id="book-page-{{ $page->number }}" class="book-page__title">{{ $page->title() }}</h2>
                                    <span class="book-page__status">{{ $page->isFirstOfSection ? $book->unlocked($page->section).' of '.$book->total($page->section).' unlocked' : 'continued' }}</span>
                                </header>

                                @foreach ($page->groups as $group)
                                    <div class="book-group">
                                        <h3 class="book-group__label"><span class="book-swatch book-swatch--{{ $group['tier']->value ?? 'none' }}" aria-hidden="true"></span>{{ BookPage::groupLabel($group) }}</h3>
                                        <ul class="book-spots">
                                            @foreach ($group['spots'] as $spot)
                                                @php
                                                    $owned = $selectedId === null || $spot->locked ? 0 : $spot->countFor($selectedId);
                                                    $state = match (true) {
                                                        $spot->locked => 'locked',
                                                        $selectedId === null => 'open',
                                                        $owned > 0 => 'own',
                                                        default => 'others',
                                                    };
                                                @endphp
                                                <li @class(['book-spot', "book-spot--{$state}", 'book-spot--safety-car' => $spot->section->value === 'safety_car']) data-book-spot="{{ $state }}">
                                                    @if ($spot->locked)
                                                        <x-stamp :stamp="$spot->stamp" size="sm" class="book-spot__stamp" />
                                                    @else
                                                        @php($stampUrl = StampBook::stampUrl($year, $spot->achievement->key, $driverSlug))
                                                        <a href="{{ $stampUrl }}" class="book-spot__button" data-stamp-src="{{ $stampUrl }}">
                                                            <span class="book-spot__art">
                                                                <x-stamp :stamp="$spot->stamp" size="sm" class="book-spot__stamp" />
                                                                <span class="book-spot__corner book-spot__corner--tl" aria-hidden="true"></span>
                                                                <span class="book-spot__corner book-spot__corner--tr" aria-hidden="true"></span>
                                                                <span class="book-spot__corner book-spot__corner--bl" aria-hidden="true"></span>
                                                                <span class="book-spot__corner book-spot__corner--br" aria-hidden="true"></span>
                                                            </span>
                                                            <span class="book-spot__name">{{ $spot->stamp['name'] }}</span>
                                                            <span class="book-spot__owners">
                                                                @foreach ($spot->shownOwners() as $owner)
                                                                    <x-headshot :earner="$owner['earner']" size="xs" class="book-spot__owner" />
                                                                    <span class="sr-only">{{ $owner['earner']->label }}</span>
                                                                @endforeach
                                                                @if ($spot->hiddenOwnerCount() > 0)
                                                                    <span class="book-spot__more">+{{ $spot->hiddenOwnerCount() }}</span>
                                                                @endif
                                                            </span>
                                                            @if ($state === 'own')
                                                                <span class="book-spot__count"><span class="sr-only">{{ $selected->label() }}: </span>×{{ $owned }}</span>
                                                            @endif
                                                        </a>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach

                                <span class="book-page__number">{{ $page->number }}</span>
                            </div>
                        </article>
                    @endforeach

                    @if ($spread->count() === 1)
                        <div class="book-page book-page--right book-page--blank" aria-hidden="true"><div class="book-page__paper"></div></div>
                    @endif
                </div>
            @endforeach
        </section>
    </div>

    <x-stamp-overlay wide />
</x-layouts.site>
