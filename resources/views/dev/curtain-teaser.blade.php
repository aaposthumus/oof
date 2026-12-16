{{--
    Local test page for the curtain teaser: a full-height theatre curtain,
    closed over the whole flag-waver frame, with the flag-waver standing
    behind it at the size and place of the revealed image. Its outline shows
    through the fabric as a backlit shadow, slightly broken where the two
    panels overlap. All values live in the first CSS rule below
    (.teaser-lab), and the sliders change them live.
--}}
<x-layouts.site title="Curtain teaser · test page" class="race-page">
    <style>
        /*
         * The values, in one place. The sliders on the page change these on
         * .teaser-lab, and "Copy values" gives them back as CSS.
         */
        .teaser-lab {
            --teaser-colour: #2a1410;
            --teaser-opacity: 0.45;
            --teaser-blur: 3px;
            --teaser-offset-x: 0px;
            --teaser-offset-y: 0px;
            --teaser-scale: 1;
            --teaser-glow: 0.35;
            --teaser-overlap: 14px;
            --teaser-seam-shift: 3px;
        }

        /*
         * The curtain: a rod along the top edge, two paper panels hanging
         * the full height, closed, the right one overlapping the left.
         */
        .teaser-stage {
            --curtain-rod-top: 0px;

            background: var(--oof-brick);
        }

        .teaser-stage .curtain {
            top: 0;
            width: calc(50% + var(--teaser-overlap) / 2);
        }

        .teaser-stage .curtain--right {
            box-shadow: -3px 0 4px rgba(42, 39, 36, 0.28);
        }

        .teaser-stage .curtain-stage__rod {
            z-index: 4;
        }

        .teaser-stage .curtain-stage__note {
            z-index: 5;
        }

        /* The backlight: warm light through the fabric, brightest behind the figure. */
        .teaser-glow {
            position: absolute;
            inset: 0;
            z-index: 2;
            pointer-events: none;
            background: radial-gradient(ellipse 62% 52% at 50% 52%, rgb(255, 205, 140), transparent 72%);
            opacity: var(--teaser-glow);
            mix-blend-mode: screen;
        }

        /*
         * The shadow: the outline from the object mask, framed exactly like
         * the revealed image (cover, 50% 30%). One copy per panel, each
         * clipped to the fabric it falls on; the front (right) panel's copy
         * is shifted a little, so the figure breaks at the overlap.
         */
        .teaser-shadow {
            position: absolute;
            inset: 0;
            z-index: 2;
            pointer-events: none;
            opacity: var(--teaser-opacity);
            filter: blur(var(--teaser-blur));
            mix-blend-mode: multiply;
        }

        .teaser-shadow--left {
            clip-path: inset(0 calc(50% + var(--teaser-overlap) / 2) 0 0);
        }

        .teaser-shadow--right {
            clip-path: inset(0 0 0 calc(50% - var(--teaser-overlap) / 2));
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

        .teaser-shadow--right .teaser-shadow__shape {
            transform: translate(calc(var(--teaser-offset-x) + var(--teaser-seam-shift)), calc(var(--teaser-offset-y) + var(--teaser-seam-shift) / 2)) scale(var(--teaser-scale));
        }

        /* The front panel's edge, drawn over the shadow. */
        .teaser-seam {
            position: absolute;
            top: 0;
            bottom: 0;
            left: calc(50% - var(--teaser-overlap) / 2);
            z-index: 3;
            width: 2px;
            pointer-events: none;
            background: rgba(42, 39, 36, 0.3);
            box-shadow: -2px 0 4px rgba(42, 39, 36, 0.25);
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
            align-content: start;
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

        .teaser-grid {
            display: flex;
            flex-wrap: wrap;
            align-items: start;
            gap: 40px 32px;
        }

        .teaser-row {
            width: var(--lab-card-width);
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
                Local test page; nothing on the race page uses it yet. A full-height curtain, closed over the whole
                frame, with the flag-waver standing behind it at the size and place of the revealed image. Its outline
                shows through the fabric as a backlit shadow, slightly broken where the panels overlap.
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
            <label>Blur <output data-for="--teaser-blur"></output><input type="range" min="0" max="20" step="0.5" data-var="--teaser-blur" data-unit="px"></label>
            <label>Backlight <output data-for="--teaser-glow"></output><input type="range" min="0" max="1" step="0.01" data-var="--teaser-glow"></label>
            <label>Offset x <output data-for="--teaser-offset-x"></output><input type="range" min="-30" max="30" step="1" data-var="--teaser-offset-x" data-unit="px"></label>
            <label>Offset y <output data-for="--teaser-offset-y"></output><input type="range" min="-60" max="60" step="1" data-var="--teaser-offset-y" data-unit="px"></label>
            <label>Scale <output data-for="--teaser-scale"></output><input type="range" min="0.6" max="1.2" step="0.01" data-var="--teaser-scale"></label>
            <label>Overlap <output data-for="--teaser-overlap"></output><input type="range" min="0" max="40" step="1" data-var="--teaser-overlap" data-unit="px"></label>
            <label>Break <output data-for="--teaser-seam-shift"></output><input type="range" min="0" max="12" step="0.5" data-var="--teaser-seam-shift" data-unit="px"></label>
            <div>
                <button type="button" data-reference aria-pressed="false">Show the real images</button>
                <button type="button" data-copy>Copy values</button>
            </div>
        </div>

        <div class="teaser-grid">
            @foreach ($flagWavers as $flagWaver)
                <section class="teaser-row" aria-label="{{ $flagWaver['name'] }}">
                    <div class="teaser-row__head">
                        <span class="teaser-row__reference" title="The revealed image (blurred until you ask)">
                            <x-art :image="$flagWaver['image']" :width="240" :label="false" />
                        </span>
                        <div>
                            <h2 class="teaser-row__title">{{ $flagWaver['name'] }}</h2>
                            <span class="teaser-row__meta">{{ $flagWaver['circuit'] }} · {{ $flagWaver['shape'] }}</span>
                        </div>
                    </div>

                    @unless ($flagWaver['hasMask'])
                        <p class="teaser-missing">No mask yet: run bin/stamp-masks.py --art resources/images/origami/characters/flag-wavers.</p>
                    @endunless

                    <div class="race-flag__card">
                        <x-tape size="medium" />
                        <div class="curtain-stage teaser-stage" style="--teaser-mask: url('{{ $flagWaver['mask'] }}')" data-curtain>
                            <span class="curtain curtain--left" aria-hidden="true"></span>
                            <span class="curtain curtain--right" aria-hidden="true"></span>
                            <span class="teaser-glow" aria-hidden="true"></span>
                            <span class="teaser-shadow teaser-shadow--left" aria-hidden="true"><span class="teaser-shadow__shape"></span></span>
                            <span class="teaser-shadow teaser-shadow--right" aria-hidden="true"><span class="teaser-shadow__shape"></span></span>
                            <span class="teaser-seam" aria-hidden="true"></span>
                            <span class="curtain-stage__rod" aria-hidden="true"></span>
                            <span class="curtain-stage__note">after the race</span>
                        </div>
                    </div>
                </section>
            @endforeach
        </div>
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
