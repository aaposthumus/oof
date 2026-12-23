<footer class="site-footer">
    <div class="site-footer__chequers" aria-hidden="true"></div>
    <div class="site-footer__stripes" aria-hidden="true"></div>

    <div class="site-footer__content">
        <a href="{{ $homeUrl() }}" class="site-footer__home">
            <img
                src="{{ Vite::asset('resources/images/ui/oof-label.png') }}"
                alt="OOF!"
                class="site-footer__logo"
                width="600"
                height="228"
            >
        </a>

        <p class="site-footer__tagline">collected with love, glued a little crooked</p>

        <p class="site-footer__disclaimer">
            OOF is an unofficial fan parody. Not affiliated with Formula 1, the FIA or any team.
            &copy;&nbsp;{{ now()->year }} theoofone.com
        </p>

        @if ($socialLinks() !== [])
            <ul class="site-footer__social">
                @foreach ($socialLinks() as $link)
                    <li>
                        <a href="{{ $link['url'] }}" class="site-footer__social-link site-footer__social-link--{{ $link['key'] }}" target="_blank" rel="noopener">{{ $link['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        @endif

        <nav class="site-footer__legal" aria-label="Legal">
            <ul class="site-footer__legal-menu">
                @foreach ($legalLinks() as $link)
                    <li>
                        <a href="{{ $link['url'] }}" class="site-footer__legal-link"{!! $link['cookieSettings'] ? ' data-cookie-settings' : '' !!}{!! $link['popup'] === null ? '' : ' data-popup-open="'.e($link['popup']).'"' !!}{!! $link['anchor'] === null ? '' : ' data-popup-anchor="'.e($link['anchor']).'"' !!}>{{ $link['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>
</footer>
