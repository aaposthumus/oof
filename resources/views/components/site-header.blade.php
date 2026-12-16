<header class="site-header" data-site-header>
    <div class="site-header__bar">
        <div class="site-header__brand">
            <span class="site-header__speed-lines" aria-hidden="true"></span>

            <a href="{{ $homeUrl() }}" class="site-header__home">
                <img
                    src="{{ Vite::asset('resources/images/ui/oof-label.png') }}"
                    alt="OOF! home"
                    class="site-header__logo"
                    width="600"
                    height="228"
                >
            </a>
        </div>

        <nav class="site-header__nav" aria-label="Main">
            <ul class="site-header__menu">
                @foreach ($mainItems() as $item)
                    <li>
                        <a
                            href="{{ $item['url'] }}"
                            @class(['site-header__link', 'is-active' => $item['active']])
                            @if ($item['current']) aria-current="{{ $item['current'] }}" @endif
                        >
                            {{ $item['icon'] }}
                            <span>{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach

                <li class="site-header__history" data-history>
                    <button
                        type="button"
                        @class(['site-header__link', 'is-active' => $isHistoryActive()])
                        aria-expanded="false"
                        aria-controls="site-header-history-menu"
                        data-history-toggle
                    >
                        {{ $icon('history') }}
                        <span>History</span>
                        <svg class="site-header__caret" viewBox="0 0 12 12" aria-hidden="true" focusable="false">
                            <path d="M2.5 4.5 6 8l3.5-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                    <ul id="site-header-history-menu" class="site-header__dropdown" data-history-menu hidden>
                        @foreach ($historyItems() as $item)
                            <li>
                                <a
                                    href="{{ $item['url'] }}"
                                    @class(['site-header__dropdown-link', 'is-active' => $item['active']])
                                    @if ($item['current']) aria-current="{{ $item['current'] }}" @endif
                                >{{ $item['label'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </li>
            </ul>
        </nav>

        <button
            type="button"
            class="site-header__toggle"
            aria-expanded="false"
            aria-controls="site-header-panel"
            data-panel-toggle
        >Menu</button>
    </div>

    <div class="site-header__kerb" aria-hidden="true"></div>

    <nav
        id="site-header-panel"
        class="site-header__panel"
        style="--site-menu-pattern: url('{{ Vite::asset('resources/images/ui/oof-menu-pattern.svg') }}')"
        aria-label="Main"
        data-panel
        hidden
    >
        <ul class="site-header__panel-menu">
            @foreach ($mainItems() as $item)
                <li>
                    <a
                        href="{{ $item['url'] }}"
                        @class(['site-header__panel-link', 'is-active' => $item['active']])
                        @if ($item['current']) aria-current="{{ $item['current'] }}" @endif
                    >
                        {{ $item['icon'] }}
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach

            <li>
                <span @class(['site-header__panel-link', 'is-active' => $isHistoryActive()])>
                    {{ $icon('history') }}
                    <span>History</span>
                </span>

                <ul class="site-header__panel-submenu">
                    @foreach ($historyItems() as $item)
                        <li>
                            <a
                                href="{{ $item['url'] }}"
                                @class(['site-header__panel-sublink', 'is-active' => $item['active']])
                                @if ($item['current']) aria-current="{{ $item['current'] }}" @endif
                            >{{ $item['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </li>
        </ul>

        <div class="site-header__panel-finish" aria-hidden="true">
            <div class="site-header__panel-chequers"></div>
            <div class="site-header__panel-stripes"></div>
        </div>
    </nav>
</header>
