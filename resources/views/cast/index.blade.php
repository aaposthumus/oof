@php
    use App\Support\Cast\CastSeason;
@endphp

<x-layouts.site title="The cast · OOF!" class="cast-page">
    <div class="cast">
        <section class="cast-intro">
            <span class="race-eyebrow">The cast · {{ $driverCount }} {{ Str::plural('driver', $driverCount) }}@if ($reserveCount > 0) · {{ $reserveCount }} {{ Str::plural('reserve', $reserveCount) }}@endif</span>
            <h1 class="cast-intro__title">{{ $text['headline'] }}</h1>
            <p class="cast-intro__lead">{{ $text['intro'] }}</p>

            <nav class="season-switcher" aria-label="Season">
                @if ($previousYear)
                    <a href="{{ CastSeason::url($previousYear) }}" class="season-switcher__arrow" aria-label="Previous season: {{ $previousYear }}" rel="prev">‹</a>
                @else
                    <span class="season-switcher__arrow is-disabled" aria-hidden="true">‹</span>
                @endif
                <span class="season-switcher__label">Season</span>
                <span class="season-switcher__year" aria-current="page">{{ $switcherYear }}</span>
                @if ($nextYear)
                    <a href="{{ CastSeason::url($nextYear) }}" class="season-switcher__arrow" aria-label="Next season: {{ $nextYear }}" rel="next">›</a>
                @else
                    <span class="season-switcher__arrow is-disabled" aria-hidden="true">›</span>
                @endif
            </nav>
        </section>

        @if ($drivers->isNotEmpty())
            <section class="cast-select" aria-labelledby="cast-select-title" data-cast-select>
                <div class="cast-roster">
                    <div class="cast-roster__head">
                        <h2 id="cast-select-title" class="cast-roster__title">Choose your racer</h2>
                        <span class="cast-roster__hint">hover a helmet to preview · click to open</span>
                    </div>

                    <ul class="cast-grid">
                        @foreach ($drivers as $driver)
                            <li @class(['cast-pick', 'cast-pick--reserve' => $driver->isReserve, 'is-selected' => $driver->driver->id === $selectedId]) data-cast-pick="cast-plate-{{ $driver->driver->id }}">
                                @if ($driver->url())
                                    <a href="{{ $driver->url() }}" class="cast-pick__link">
                                @else
                                    <span class="cast-pick__link" tabindex="0">
                                @endif
                                    <x-headshot :earner="$driver->earner" :size="$driver->isReserve ? 'lg' : 'xl'" number class="cast-pick__headshot" />
                                    <x-nickname :name="$driver->label()" class="nickname-label nickname-label--sm cast-pick__name" />
                                    @if ($teamsOnPicks && $driver->teamPunName)
                                        <span class="cast-pick__team">{{ $driver->teamPunName }}</span>
                                    @endif
                                @if ($driver->url())
                                    </a>
                                @else
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="cast-selected" aria-live="polite" data-cast-selected>
                    @foreach ($drivers as $driver)
                        <template id="cast-plate-{{ $driver->driver->id }}">
                            <x-cast-plate :driver="$driver" />
                            @if ($driver->url())
                                <a href="{{ $driver->url() }}" class="cast-selected__button">See the trophy cabinet →</a>
                            @endif
                        </template>
                    @endforeach

                    @php($selected = $drivers->first(fn ($driver) => $driver->driver->id === $selectedId) ?? $drivers->first())
                    <div class="cast-selected__body" data-cast-selected-body>
                        <x-cast-plate :driver="$selected" eager />
                        @if ($selected->url())
                            <a href="{{ $selected->url() }}" class="cast-selected__button">See the trophy cabinet →</a>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        @if ($presenters->isNotEmpty() || $supporting->isNotEmpty())
            <section class="cast-starring" aria-labelledby="cast-starring-title">
                <div class="cast-starring__head">
                    <span class="race-eyebrow">Also starring</span>
                    <h2 id="cast-starring-title" class="race-heading cast-starring__title">The supporting cast</h2>
                </div>

                @if ($presenters->isNotEmpty())
                    <ul class="character-cards character-cards--presenters">
                        @foreach ($presenters as $character)
                            <li class="character-card character-card--large">
                                <span class="character-card__picture">
                                    <x-art :image="App\Support\Races\Artwork::character($character)" :width="800" sizes="(width >= 80rem) 560px, 90vw" class="character-card__image" />
                                </span>
                                <div class="character-card__text">
                                    <x-nickname-label size="lg" class="character-card__name">{{ $character->name }}</x-nickname-label>
                                    <span class="character-card__role">{{ $character->role }}</span>
                                    @if ($character->publicBio())
                                        <p class="character-card__bio">{{ $character->publicBio() }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($supporting->isNotEmpty())
                    <ul class="character-cards">
                        @foreach ($supporting as $character)
                            <li class="character-card">
                                <span class="character-card__picture">
                                    <x-art :image="App\Support\Races\Artwork::character($character)" :width="480" sizes="(width >= 80rem) 270px, 45vw" class="character-card__image" />
                                </span>
                                <div class="character-card__text">
                                    <x-nickname-label class="character-card__name">{{ $character->name }}</x-nickname-label>
                                    <span class="character-card__role">{{ $character->role }}</span>
                                    @if ($character->publicBio())
                                        <p class="character-card__bio">{{ $character->publicBio() }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
    </div>
</x-layouts.site>
