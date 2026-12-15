@php
    $steps = [
        ['A race weekend happens', 'Practice, qualifying and the race run on the real Formula One calendar.'],
        ['Stamps are awarded automatically', "Once a session's results are final, the race data decides which drivers earn which stamps. Nobody picks them by hand."],
        ['Every season starts locked', 'All stamps begin the season locked. Each one unlocks the first time a driver earns it.'],
        ['Into the Stamp Book', 'Earned stamps are glued into the Stamp Book, and the OOFscore adds up as the season goes on.'],
    ];

    $rules = [
        ['oof', 'Oof', 'OOF stamps earn points. The higher the tier, the more points.'],
        ['glory', 'Glorious', 'Glory stamps are honours. They go in the Stamp Book but earn no points.'],
        ['safety-car', 'Safety Car', 'Stamps earned by the Safety Car do not count towards any OOFscore.'],
    ];
@endphp

<x-layouts.site title="About · OOF!" class="about-page">
    <div class="about">
        <section class="about-hero">
            <img
                src="{{ Vite::asset('resources/images/ui/footprints-race-gag.png') }}"
                alt=""
                aria-hidden="true"
                class="about-footprints"
                width="1665"
                height="714"
            >

            <div class="about-hero__text">
                <span class="about-eyebrow">About OOF</span>
                <h1 class="about-hero__title">A Formula One season, collected in stamps.</h1>
                <p class="about-hero__lead">OOF follows the real calendar with a grid of papercraft drivers in homemade cardboard cars. Every race weekend, the real race data decides which stamps they earn. Some are glorious, most are oofs, all of them get glued in.</p>
            </div>

            <div class="about-polaroid">
                <div class="about-polaroid__backing" aria-hidden="true"></div>
                <div class="about-polaroid__photo">
                    <div class="about-polaroid__picture">
                        <img
                            src="{{ Vite::asset('resources/images/ui/oof-label.png') }}"
                            alt="OOF! logo"
                            class="about-polaroid__label"
                            width="600"
                            height="228"
                        >
                    </div>
                    <span class="about-polaroid__caption">theoofone.com</span>
                </div>
                <x-tape size="large" />
            </div>
        </section>

        <section class="about-steps" aria-labelledby="about-how-it-works">
            <h2 id="about-how-it-works" class="about-heading">How it works</h2>

            <ol class="about-steps__list">
                @foreach ($steps as [$title, $text])
                    <li class="about-step">
                        <x-tape size="small" />
                        <span class="about-step__number" aria-hidden="true">{{ $loop->iteration }}</span>
                        <div class="about-step__body">
                            <h3 class="about-step__title">{{ $title }}</h3>
                            <p class="about-step__text">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="about-score" aria-labelledby="about-oofscore">
            <div class="about-score__rules">
                <span class="about-eyebrow">The OOFscore</span>
                <h2 id="about-oofscore" class="about-heading">Only oofs score.</h2>

                <ul class="about-rules">
                    @foreach ($rules as [$key, $badge, $text])
                        <li class="about-rule">
                            <span class="about-rule__badge about-rule__badge--{{ $key }}">{{ $badge }}</span>
                            <span class="about-rule__text">{{ $text }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="about-points">
                <div class="about-points__head">
                    <h3 class="about-points__title">Base points per OOF stamp</h3>
                    <span class="about-points__by">by tier</span>
                </div>

                <table class="about-points__table">
                    <thead class="sr-only">
                        <tr>
                            <th scope="col">Tier</th>
                            <th scope="col">Points</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tierPoints as $row)
                            <tr class="about-points__row" data-tier="{{ $row['tier'] }}">
                                <th scope="row" class="about-points__tier">
                                    <span class="about-points__tier-label">
                                        <span class="about-points__swatch about-points__swatch--{{ $row['tier'] }}" aria-hidden="true"></span>
                                        {{ $row['label'] }}
                                    </span>
                                </th>
                                <td class="about-points__value">{{ $row['points'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="about-points__notes">
                    <p>Getting lapped in a top car counts double. Breaking down in a backmarker counts half.</p>
                    <p>Every penalty counts, every time.</p>
                </div>
            </div>
        </section>

        <div @class(['about-more', 'about-more--credits-only' => $socialLinks === []])>
            @if ($socialLinks !== [])
                <section class="about-follow" aria-labelledby="about-follow-along">
                    <h2 id="about-follow-along" class="about-heading about-heading--small">Follow along</h2>

                    <ul class="about-follow__list">
                        @foreach ($socialLinks as $link)
                            <li>
                                <a href="{{ $link['url'] }}" class="about-follow__link" target="_blank" rel="noopener">
                                    <span class="about-follow__name">{{ $link['label'] }}</span>
                                    @if ($link['handle'] !== '')
                                        <span class="about-follow__handle">{{ $link['handle'] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="about-credits" aria-labelledby="about-credits-title">
                <h2 id="about-credits-title" class="about-heading about-heading--small">Credits</h2>

                <ul class="about-credits__list">
                    @foreach ($credits as $credit)
                        <li class="about-credit">
                            <a href="{{ $credit['url'] }}" class="about-credit__name" target="_blank" rel="noopener">{{ $credit['name'] }}</a>
                            <span class="about-credit__use">{{ $credit['use'] }}</span>
                            @if ($credit['licence'] !== null && $credit['licence_url'] !== null)
                                <a href="{{ $credit['licence_url'] }}" class="about-link about-credit__licence" target="_blank" rel="noopener license">{{ $credit['licence'] }}</a>
                            @elseif ($credit['licence'] !== null)
                                <span class="about-credit__licence">{{ $credit['licence'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <section class="about-closing" aria-label="Disclaimer">
            <div class="about-disclaimer">
                <span class="about-disclaimer__badge">Disclaimer</span>
                <p class="about-disclaimer__text">OOF is an unofficial fan parody. It is not affiliated with Formula 1, the FIA, any team or any driver. The characters are affectionate caricatures. F1 and related marks are trademarks of Formula One Licensing B.V.</p>
            </div>

            <p class="about-closing__contact">Spotted a wrong stamp or want to say hello? <a href="{{ route('contact') }}" class="about-link about-closing__link">Get in touch →</a></p>
        </section>
    </div>
</x-layouts.site>
