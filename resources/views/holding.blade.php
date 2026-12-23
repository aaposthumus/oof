@php($title = match ($popup) {
    'contact' => 'Contact · OOF!',
    'privacy' => 'Privacy · OOF!',
    default => 'OOF! · Coming February 2027',
})

<x-layouts.site :header="false" :holding="true" :title="$title" class="holding-page">
    <section class="holding-hero">
        <div class="holding-hero__band" aria-hidden="true">
            <span></span>
            <span></span>
            <span></span>
        </div>

        <div class="holding-disc">
            <span class="holding-disc__stripes" aria-hidden="true"></span>
            <img
                src="{{ Vite::asset('resources/images/ui/oof-label.png') }}"
                alt="OOF!"
                class="holding-disc__label"
                width="600"
                height="228"
            >
        </div>

        <div class="holding-hero__text">
            <p class="holding-eyebrow"><span class="holding-hero__domain">theoofone.com · </span>coming February 2027</p>
            <h1 class="holding-hero__title">Something's being glued together.</h1>
        </div>
    </section>

    <section class="holding-reveal">
        <div class="holding-box" aria-hidden="true">
            <div class="holding-box__shadow"></div>
            <div class="holding-box__body">
                <div class="holding-box__lid"></div>
                <div class="holding-box__front"></div>
                <div class="holding-box__tape"></div>
                <div class="holding-box__note">
                    <div class="holding-box__note-label">Contents</div>
                    <div class="holding-box__note-text">drivers inside,<br>glue still drying</div>
                </div>
                <div class="holding-box__fragile">FRAGILE · THIS WAY UP ↑</div>
                <div class="holding-box__stamp">DO NOT<br>OPEN</div>
            </div>
        </div>

        <div class="holding-reveal__content" data-countdown data-reveal-at="{{ $countdown->revealAt->toIso8601String() }}">
            <div class="holding-reveal__heading">
                <p class="holding-eyebrow holding-eyebrow--reveal">The reveal · {{ $countdown->revealDate() }}</p>
                <h2 class="holding-reveal__title" data-countdown-title>{{ $countdown->isOpen() ? 'The box is open' : 'The box opens in' }}</h2>
            </div>

            @unless ($countdown->isOpen())
                @php($remaining = $countdown->remaining())

                <div class="holding-tiles" role="timer" data-countdown-tiles>
                    @foreach (['days' => 'days', 'hours' => 'hours', 'minutes' => 'min', 'seconds' => 'sec'] as $unit => $label)
                        <div class="holding-tile">
                            <span class="holding-tile__value" data-countdown-{{ $unit }}>{{ $remaining[$unit] }}</span>
                            <span class="holding-tile__label">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
            @endunless

            @if ($socialLinks !== [])
                <div class="holding-social">
                    <p class="holding-social__intro">peek through the gaps in the meantime</p>

                    <ul class="holding-social__list">
                        @foreach ($socialLinks as $link)
                            <li>
                                <a
                                    href="{{ $link['url'] }}"
                                    class="holding-social__button holding-social__button--{{ $link['key'] }}"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <span class="holding-social__name">{{ $link['label'] }}</span>
                                    @if ($link['handle'] !== '')
                                        <span class="holding-social__handle">{{ $link['handle'] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </section>

    <x-stamp-overlay :open="$popup">
        <div class="popup popup--contact" data-popup="contact" data-popup-label="Contact" data-popup-path="{{ route('contact', absolute: false) }}" @if ($popup !== 'contact') hidden @endif>
            @include('contact.content', ['popup' => true])
        </div>
        <div class="popup popup--privacy" data-popup="privacy" data-popup-label="Privacy" data-popup-path="{{ route('privacy', absolute: false) }}" @if ($popup !== 'privacy') hidden @endif>
            @include('privacy.article', ['popup' => true])
        </div>
    </x-stamp-overlay>
</x-layouts.site>
