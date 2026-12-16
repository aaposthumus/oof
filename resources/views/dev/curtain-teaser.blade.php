{{--
    Local test page for the curtain teaser: the flag-waver curtain of the
    race page (x-flag-waver-curtain, styled in resources/css/app.css), closed,
    for four flag-wavers, with sliders to tune the shadow. The sliders set the
    shadow's variables on each curtain; the race page's values live in
    .curtain-stage in app.css.
--}}
<x-layouts.site title="Curtain teaser · test page" class="race-page">
    <style>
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
                Local test page. The closed flag-waver curtain of the race page, with the flag-waver's outline showing
                through the fabric as a backlit shadow. The sliders change it here only; the race page's values live in
                .curtain-stage in resources/css/app.css.
            </p>
        </div>

        <div class="teaser-controls" data-teaser-controls>
            <div>
                <span class="teaser-row__meta">Size</span><br>
                <button type="button" data-size="desktop" aria-pressed="true">Desktop 564</button>
                <button type="button" data-size="390" aria-pressed="false">Mobile 390</button>
                <button type="button" data-size="320" aria-pressed="false">Mobile 320</button>
            </div>
            <label>Opacity <output data-for="--curtain-shadow-opacity"></output><input type="range" min="0" max="1" step="0.01" data-var="--curtain-shadow-opacity"></label>
            <label>Blur at desktop (px) <output data-for="--curtain-shadow-blur"></output><input type="range" min="0" max="30" step="0.5" data-var="--curtain-shadow-blur"></label>
            <label>Backlight <output data-for="--curtain-backlight"></output><input type="range" min="0" max="1" step="0.01" data-var="--curtain-backlight"></label>
            <label>Offset x <output data-for="--curtain-shadow-offset-x"></output><input type="range" min="-30" max="30" step="1" data-var="--curtain-shadow-offset-x" data-unit="px"></label>
            <label>Offset y <output data-for="--curtain-shadow-offset-y"></output><input type="range" min="-60" max="60" step="1" data-var="--curtain-shadow-offset-y" data-unit="px"></label>
            <label>Scale <output data-for="--curtain-shadow-scale"></output><input type="range" min="0.6" max="1.2" step="0.01" data-var="--curtain-shadow-scale"></label>
            <label>Overlap <output data-for="--curtain-overlap"></output><input type="range" min="0" max="40" step="1" data-var="--curtain-overlap" data-unit="px"></label>
            <label>Break <output data-for="--curtain-shadow-break"></output><input type="range" min="0" max="12" step="0.5" data-var="--curtain-shadow-break" data-unit="px"></label>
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

                    @unless ($flagWaver['shadow']->exists())
                        <p class="teaser-missing">No mask yet, so no shadow: run bin/stamp-masks.py --art resources/images/origami/characters/flag-wavers.</p>
                    @endunless

                    <div class="race-flag__card">
                        <x-tape size="medium" />
                        <x-flag-waver-curtain :image="$flagWaver['image']" :shadow="$flagWaver['shadow']" />
                    </div>
                </section>
            @endforeach
        </div>
    </div>

    <script>
        (() => {
            const lab = document.querySelector('[data-teaser-lab]');
            const controls = lab.querySelector('[data-teaser-controls]');
            const curtains = lab.querySelectorAll('.curtain-stage');
            const style = getComputedStyle(curtains[0]);

            controls.querySelectorAll('input[data-var]').forEach((input) => {
                const name = input.dataset.var;
                const unit = input.dataset.unit ?? '';
                const output = controls.querySelector(`output[data-for="${name}"]`);
                input.value = parseFloat(style.getPropertyValue(name));
                output.textContent = style.getPropertyValue(name).trim();

                input.addEventListener('input', () => {
                    curtains.forEach((curtain) => curtain.style.setProperty(name, input.value + unit));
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
                const css = names.map((name) => `    ${name}: ${getComputedStyle(curtains[0]).getPropertyValue(name).trim()};`).join('\n');
                navigator.clipboard?.writeText(css);
                event.currentTarget.textContent = 'Copied';
            });
        })();
    </script>
</x-layouts.site>
