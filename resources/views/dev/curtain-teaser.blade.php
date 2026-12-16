{{--
    Local test page for the curtain teaser: the closed curtain of the race
    page, with the flag-waver's outline as a soft shadow on the fabric, as if
    lit from behind. Three variants per flag-waver:
    A. shadow, B. shadow plus the top of a chequered flag above the rod,
    C. shadow with a slow sway. All shadow values live in the first CSS rule
    below (.teaser-lab), and the sliders change them live. Scale grows or
    shrinks the shadow from its bottom centre (1 = the real size).
--}}
<x-layouts.site title="Curtain teaser · test page" class="race-page">
    <style>
        /*
         * The shadow values, in one place. The sliders on the page change
         * these on .teaser-lab, and "Copy values" gives them back as CSS.
         */
        .teaser-lab {
            --teaser-colour: #2a1410;
            --teaser-opacity: 0.32;
            --teaser-blur: 7px;
            --teaser-offset-x: 0px;
            --teaser-offset-y: 6px;
            --teaser-scale: 1;
            --teaser-glow: 0.18;
            --teaser-sway-duration: 9s;
            --teaser-sway-distance: 3px;
            --teaser-sway-angle: 0.6deg;
            --teaser-pole-height: 118px;
        }

        /* The shadow: the outline from the object mask, sized and placed
           like the revealed image (cover, 50% 30%), only on the fabric. */
        .teaser-stage {
            container-type: size;
        }

        .teaser-shadow,
        .teaser-glow {
            position: absolute;
            inset: 0;
            z-index: 2;
            pointer-events: none;
            clip-path: inset(calc(var(--curtain-rod-top) + 8px) 0 0 0);
        }

        .teaser-glow {
            background: radial-gradient(ellipse 55% 45% at 50% 62%, rgba(255, 214, 150, 1), transparent 70%);
            opacity: var(--teaser-glow);
            mix-blend-mode: screen;
        }

        .teaser-shadow {
            opacity: var(--teaser-opacity);
            filter: blur(var(--teaser-blur));
            mix-blend-mode: multiply;
        }

        .teaser-shadow__shape {
            position: absolute;
            inset: 0;
            background: var(--teaser-colour);
            mask-image: var(--teaser-mask);
            mask-mode: luminance;
            mask-size: cover;
            mask-position: 50% 30%;
            mask-repeat: no-repeat;
            transform: translate(var(--teaser-offset-x), var(--teaser-offset-y)) scale(var(--teaser-scale));
            transform-origin: 50% 100%;
        }

        .curtain-stage .curtain-stage__rod {
            z-index: 3;
        }

        .curtain-stage .curtain-stage__note {
            z-index: 4;
        }

        /* B: the top of a chequered flag above the rod, where the real flag is. */
        .teaser-flag {
            --flag-left: calc(50% + (var(--flag-x) - 0.5) * max(100cqw, 100cqh * 0.8003));

            position: absolute;
            top: calc(var(--curtain-rod-top) - var(--teaser-pole-height) + 4px);
            left: var(--flag-left);
            z-index: 1;
            width: 7px;
            height: var(--teaser-pole-height);
            margin-left: -3px;
            background: var(--oof-soft);
            border-radius: 3px;
        }

        .teaser-flag::before {
            content: '';
            position: absolute;
            top: -6px;
            left: -3px;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: var(--oof-mustard);
            box-shadow: inset 0 0 0 2px var(--oof-charcoal);
        }

        .teaser-flag::after {
            content: '';
            position: absolute;
            top: 8px;
            left: 7px;
            width: 96px;
            height: 62px;
            background: conic-gradient(#2a2724 25%, #fffcf5 0 50%, #2a2724 0 75%, #fffcf5 0) 0 0 / 21px 21px;
            box-shadow: 0 2px 0 rgba(42, 39, 36, 0.2);
            transform: skewY(-6deg);
            transform-origin: 0 0;
        }

        .teaser-flag--flipped::after {
            left: auto;
            right: 7px;
            transform: skewY(6deg);
            transform-origin: 100% 0;
        }

        /* C: a slow, subtle sway, as if the animal shifts its weight. */
        .teaser--sway .teaser-shadow__shape {
            animation: teaser-sway var(--teaser-sway-duration) ease-in-out infinite alternate;
        }

        @keyframes teaser-sway {
            from {
                transform: translate(calc(var(--teaser-offset-x) - var(--teaser-sway-distance)), var(--teaser-offset-y)) scale(var(--teaser-scale)) rotate(calc(var(--teaser-sway-angle) * -1));
            }

            to {
                transform: translate(calc(var(--teaser-offset-x) + var(--teaser-sway-distance)), var(--teaser-offset-y)) scale(var(--teaser-scale)) rotate(var(--teaser-sway-angle));
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .teaser--sway .teaser-shadow__shape {
                animation: none;
            }
        }

        /* The page around it. */
        .teaser-lab {
            display: grid;
            gap: 40px;
            padding: 32px 24px 96px;
            color: var(--oof-charcoal);
            background: var(--oof-band);
        }

        .teaser-lab__intro {
            display: grid;
            gap: 10px;
            max-width: 900px;
        }

        .teaser-lab__intro h1 {
            margin: 0;
            font-family: var(--oof-titan);
            font-weight: 400;
            font-size: 40px;
        }

        .teaser-lab__intro p {
            margin: 0;
            color: var(--oof-soft);
            line-height: 1.5;
        }

        .teaser-controls {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 14px 22px;
            padding: 14px 18px;
            background: var(--oof-paper);
            border-radius: 8px;
            box-shadow: var(--oof-card-shadow);
        }

        .teaser-controls label {
            display: grid;
            gap: 4px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--oof-soft);
        }

        .teaser-controls output {
            font-weight: 700;
            text-transform: none;
            letter-spacing: 0;
            color: var(--oof-charcoal);
        }

        .teaser-controls button {
            padding: 7px 12px;
            font: inherit;
            font-weight: 800;
            font-size: 14px;
            color: var(--oof-charcoal);
            background: var(--oof-cream);
            border: 0;
            border-radius: 6px;
            cursor: pointer;
        }

        .teaser-controls button[aria-pressed='true'] {
            background: var(--oof-mustard);
        }

        .teaser-row {
            display: grid;
            gap: 16px;
        }

        .teaser-row__head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 14px;
        }

        .teaser-row__title {
            margin: 0;
            font-family: var(--oof-titan);
            font-weight: 400;
            font-size: 26px;
        }

        .teaser-row__meta {
            font-size: 14px;
            color: var(--oof-soft);
        }

        .teaser-row__reference {
            width: 56px;
            height: 70px;
            overflow: hidden;
            border-radius: 4px;
            background: var(--oof-cream);
            transition: width 0.2s, height 0.2s;
        }

        .teaser-lab:not(.show-reference) .teaser-row__reference {
            filter: blur(10px);
        }

        .teaser-row__variants {
            display: flex;
            gap: 32px;
            overflow-x: auto;
            padding: 16px 4px 20px;
        }

        .teaser-variant {
            display: grid;
            flex: none;
            gap: 12px;
            align-content: start;
            width: var(--lab-card-width);
        }

        .teaser-variant__label {
            font-weight: 800;
            font-size: 15px;
        }

        .teaser-lab .race-flag__card {
            padding: var(--lab-card-padding);
        }

        .teaser-lab .curtain-stage {
            height: var(--lab-stage-height);
        }

        .teaser-lab[data-size='desktop'] {
            --lab-card-width: 564px;
            --lab-card-padding: 16px;
            --lab-stage-height: 500px;
        }

        .teaser-lab[data-size='390'] {
            --lab-card-width: 350px;
            --lab-card-padding: 12px;
            --lab-stage-height: 360px;
        }

        .teaser-lab[data-size='320'] {
            --lab-card-width: 280px;
            --lab-card-padding: 12px;
            --lab-stage-height: 360px;
        }

        .teaser-lab .curtain-stage__note {
            font-size: 16px;
        }

        .teaser-missing {
            margin: 0;
            padding: 12px 16px;
            font-weight: 700;
            background: var(--oof-paper);
            border-radius: 6px;
        }
    </style>

    <div class="teaser-lab" data-size="desktop" data-teaser-lab>
        <div class="teaser-lab__intro">
            <h1>Curtain teaser</h1>
            <p>
                Local test page; nothing on the race page uses it yet. The flag-waver's outline (from its object mask)
                as a soft shadow on the closed curtain, at the size and place of the revealed image. A: shadow.
                B: shadow plus the top of a chequered flag above the rod, over the real flag. C: shadow with a slow sway
                (off with reduced motion).
            </p>
        </div>

        <div class="teaser-controls" data-teaser-controls>
            <div>
                <span class="teaser-row__meta">Size</span><br>
                <button type="button" data-size="desktop" aria-pressed="true">Desktop 564</button>
                <button type="button" data-size="390" aria-pressed="false">Mobile 390</button>
                <button type="button" data-size="320" aria-pressed="false">Mobile 320</button>
            </div>
            <label>Opacity <output data-for="--teaser-opacity"></output><input type="range" min="0" max="1" step="0.01" data-var="--teaser-opacity"></label>
            <label>Blur <output data-for="--teaser-blur"></output><input type="range" min="0" max="30" step="0.5" data-var="--teaser-blur" data-unit="px"></label>
            <label>Offset x <output data-for="--teaser-offset-x"></output><input type="range" min="-30" max="30" step="1" data-var="--teaser-offset-x" data-unit="px"></label>
            <label>Offset y <output data-for="--teaser-offset-y"></output><input type="range" min="-40" max="220" step="2" data-var="--teaser-offset-y" data-unit="px"></label>
            <label>Scale <output data-for="--teaser-scale"></output><input type="range" min="0.4" max="1.3" step="0.01" data-var="--teaser-scale"></label>
            <label>Backlight <output data-for="--teaser-glow"></output><input type="range" min="0" max="0.6" step="0.01" data-var="--teaser-glow"></label>
            <label>Sway <output data-for="--teaser-sway-distance"></output><input type="range" min="0" max="12" step="0.5" data-var="--teaser-sway-distance" data-unit="px"></label>
            <label>Sway time <output data-for="--teaser-sway-duration"></output><input type="range" min="3" max="20" step="0.5" data-var="--teaser-sway-duration" data-unit="s"></label>
            <div>
                <button type="button" data-reference aria-pressed="false">Show the real images</button>
                <button type="button" data-copy>Copy values</button>
            </div>
        </div>

        @foreach ($flagWavers as $flagWaver)
            <section class="teaser-row" aria-label="{{ $flagWaver['name'] }}">
                <div class="teaser-row__head">
                    <span class="teaser-row__reference" title="The revealed image (blurred until you ask)">
                        <x-art :image="$flagWaver['image']" :width="240" :label="false" />
                    </span>
                    <h2 class="teaser-row__title">{{ $flagWaver['name'] }}</h2>
                    <span class="teaser-row__meta">{{ $flagWaver['circuit'] }} · {{ $flagWaver['shape'] }} · flag at {{ round($flagWaver['flagX'] * 100) }}%</span>
                </div>

                @unless ($flagWaver['hasMask'])
                    <p class="teaser-missing">No mask yet: run bin/stamp-masks.py --art resources/images/origami/characters/flag-wavers.</p>
                @endunless

                <div class="teaser-row__variants">
                    @foreach (['a' => 'A. Shadow', 'b' => 'B. Shadow plus flag', 'c' => 'C. Shadow with movement'] as $variant => $label)
                        <div class="teaser-variant">
                            <span class="teaser-variant__label">{{ $label }}</span>
                            <div class="race-flag__card">
                                <x-tape size="medium" />
                                <div @class(['curtain-stage', 'teaser-stage', 'teaser--sway' => $variant === 'c']) style="--teaser-mask: url('{{ $flagWaver['mask'] }}'); --flag-x: {{ $flagWaver['flagX'] }}" data-curtain>
                                    @if ($variant === 'b')
                                        <span @class(['teaser-flag', 'teaser-flag--flipped' => $flagWaver['flagX'] > 0.6]) aria-hidden="true"></span>
                                    @endif
                                    <span class="curtain curtain--left" aria-hidden="true"></span>
                                    <span class="curtain curtain--right" aria-hidden="true"></span>
                                    <span class="teaser-glow" aria-hidden="true"></span>
                                    <span class="teaser-shadow" aria-hidden="true"><span class="teaser-shadow__shape"></span></span>
                                    <span class="curtain-stage__rod" aria-hidden="true"></span>
                                    <span class="curtain-stage__note">after the race</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <script>
        (() => {
            const lab = document.querySelector('[data-teaser-lab]');
            const controls = lab.querySelector('[data-teaser-controls]');
            const style = getComputedStyle(lab);

            controls.querySelectorAll('input[data-var]').forEach((input) => {
                const name = input.dataset.var;
                const unit = input.dataset.unit ?? '';
                const output = controls.querySelector(`output[data-for="${name}"]`);
                input.value = parseFloat(style.getPropertyValue(name));
                output.textContent = style.getPropertyValue(name).trim();

                input.addEventListener('input', () => {
                    lab.style.setProperty(name, input.value + unit);
                    output.textContent = input.value + unit;
                });
            });

            const sizeButtons = controls.querySelectorAll('button[data-size]');
            const showSize = (size) => {
                lab.dataset.size = size;
                sizeButtons.forEach((other) => other.setAttribute('aria-pressed', String(other.dataset.size === size)));
            };

            sizeButtons.forEach((button) => button.addEventListener('click', () => showSize(button.dataset.size)));

            const requested = new URLSearchParams(location.search).get('size');

            if ([...sizeButtons].some((button) => button.dataset.size === requested)) {
                showSize(requested);
            }

            controls.querySelector('[data-reference]').addEventListener('click', (event) => {
                const shown = lab.classList.toggle('show-reference');
                event.currentTarget.setAttribute('aria-pressed', String(shown));
            });

            controls.querySelector('[data-copy]').addEventListener('click', (event) => {
                const names = [...controls.querySelectorAll('input[data-var]')].map((input) => input.dataset.var);
                const css = names.map((name) => `    ${name}: ${getComputedStyle(lab).getPropertyValue(name).trim()};`).join('\n');
                navigator.clipboard?.writeText(css);
                event.currentTarget.textContent = 'Copied';
            });
        })();
    </script>
</x-layouts.site>
