@php
    $collected = [
        ['Server logs', 'IP address, browser, page requested and time. Collected automatically by our host for every visit.'],
        ...($analyticsEnabled ? [['Google Analytics', 'Which pages are read and for how long. Only loaded after you accept analytics cookies.']] : []),
        ['Contact form', 'Your email address, topic, message and, if you give it, your name.'],
        ['Cloudflare Turnstile', 'A check that the contact form is sent by a person. Cloudflare processes technical data about your browser for this.'],
    ];

    $kept = [
        ['Server logs', '14 days'],
        ...($analyticsEnabled ? [['Google Analytics', '14 months']] : []),
        ['Contact messages', 'Until answered, then 6 months'],
        ['Turnstile', 'Not stored by us'],
    ];
@endphp

<x-layouts.site title="Privacy · OOF!" class="privacy-page">
    <div class="privacy">
        <img
            src="{{ Vite::asset('resources/images/ui/footprints-race-gag.png') }}"
            alt=""
            aria-hidden="true"
            class="privacy-footprints"
            width="1665"
            height="714"
        >

        <nav class="privacy-toc" aria-label="On this page" data-privacy-toc>
            <span class="privacy-toc__title">On this page</span>

            @foreach ($sections as $id => $title)
                <a href="#{{ $id }}" class="privacy-toc__link" data-privacy-toc-link>
                    <span class="privacy-toc__number">{{ $loop->iteration }}</span>{{ $title }}
                </a>
            @endforeach
        </nav>

        <article class="privacy-article">
            <div class="privacy-intro">
                <span class="privacy-intro__eyebrow">Privacy</span>
                <h1 class="privacy-intro__title">What we keep, and why.</h1>
                <p class="privacy-intro__lead">We collect as little as we can. This page lists all of it. <span class="privacy-intro__updated">Last updated: {{ $updatedAt }}.</span></p>
            </div>

            @foreach ($sections as $id => $title)
                <section id="{{ $id }}" class="privacy-section">
                    <h2 class="privacy-section__title">
                        <span class="privacy-section__number">{{ $loop->iteration }}</span>{{ $title }}
                    </h2>

                    @switch ($id)
                        @case ('who-we-are')
                            <p class="privacy-section__text">
                                @if ($ownerName !== '')
                                    theoofone.com is a non-commercial fan site run by {{ $ownerName }}.
                                @else
                                    theoofone.com is a non-commercial fan site.
                                @endif
                                You can reach us through our <a href="{{ $contactUrl }}" class="privacy-text-link">contact form</a>.
                            </p>
                            @break

                        @case ('what-we-collect')
                            <p class="privacy-section__text">{{ $analyticsEnabled ? 'Four' : 'Three' }} things, and nothing else.</p>

                            <div class="privacy-rows">
                                @foreach ($collected as [$label, $description])
                                    <div class="privacy-row">
                                        <span class="privacy-row__label">{{ $label }}</span>
                                        <span class="privacy-row__value">{{ $description }}</span>
                                    </div>
                                @endforeach
                            </div>
                            @break

                        @case ('why-we-collect-it')
                            <p class="privacy-section__text">
                                Server logs keep the site running and safe.
                                @if ($analyticsEnabled)
                                    Analytics tell us which pages are useful.
                                @endif
                                Contact form messages let us answer you. Turnstile keeps spam out of the inbox. We never sell data or use it for advertising.
                            </p>
                            @break

                        @case ('how-long-we-keep-it')
                            <div class="privacy-rows">
                                @foreach ($kept as [$label, $period])
                                    <div class="privacy-row">
                                        <span class="privacy-row__label">{{ $label }}</span>
                                        <span class="privacy-row__value">{{ $period }}</span>
                                    </div>
                                @endforeach
                            </div>
                            @break

                        @case ('cookies-and-your-choices')
                            @if ($analyticsEnabled)
                                <p class="privacy-section__text">Necessary cookies are always on. Analytics cookies are off until you switch them on, and you can change your choice at any time. You can ask us to see, correct or delete anything you sent through the contact form.</p>

                                <div>
                                    <a href="#cookies-and-your-choices" class="privacy-button" data-cookie-settings>Open cookie settings</a>
                                </div>
                            @else
                                <p class="privacy-section__text">We only use the cookies the site needs to work, such as keeping the contact form secure. There are no analytics or advertising cookies. You can ask us to see, correct or delete anything you sent through the contact form.</p>
                            @endif
                            @break

                        @case ('questions')
                            <p class="privacy-section__text">If anything on this page is unclear, write to us. You can also file a complaint with the Dutch Data Protection Authority (Autoriteit Persoonsgegevens).</p>

                            <a href="{{ $contactUrl }}" class="privacy-section__link">Go to the contact page →</a>
                            @break
                    @endswitch
                </section>
            @endforeach
        </article>
    </div>
</x-layouts.site>
