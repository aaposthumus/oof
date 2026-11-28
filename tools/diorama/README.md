# OOF.ONE track models

Renders each circuit as a floating paper track model (a chunky low-poly slab of
asphalt, like an N64 course preview) for slide 3 of the round preview. Drawn in code
from the real outline, with real heights. Made once per circuit, reused every year.

Output: `resources/images/origami/dioramas/<file>.png` (1080 x 1350, the carousel size).

## How it works

1. `prep.mjs` builds the model data per circuit:
   - shape: the current outline from `outlines/` (bacinger/f1-circuits, MIT)
   - heights and sector boundaries: from `telemetry/<circuitId>.json` (made by
     `telemetry.py` with FastF1, run once in a throwaway Docker container). The lap is
     aligned onto the outline automatically, so an older telemetry layout still works.
     Circuits without telemetry (Shanghai, Madring, Las Vegas, Sepang) stay flat.
   - start line and driving direction from the telemetry; road width that narrows in
     hairpins and where two parts of a track run close; kerbs on tight corners; extra
     clearance where a track crosses itself.
   Result: `build/<circuitId>.json`.
2. `page.html` builds the 3D model with three.js: one fold about every 24 m, heights
   exaggerated 4x, red and white barriers in corners, alternating dark and light
   asphalt sections of about 100 m anchored on the start line, yellow tape at the
   sector lines, a chequered gantry. Open it with `--preview` to turn it around or
   "fly the lap".
3. `render.mjs` opens the page in headless Chromium (render mode: no buttons, camera
   fitted to the model, best angle chosen) and saves the PNG.

Settings at the top of `prep.mjs`: EXAGGERATE, SAMPLE_M, MODEL_STEP, ROAD.

## Setup (once)

Node only (no Python) for rendering. In Sail:

    cd tools/diorama
    npm install && npx playwright install chromium


## Use

    node render.mjs villeneuve              # one circuit (Jolpica circuitId)
    node render.mjs --all                   # every circuit in circuits.json
    node render.mjs --all --fresh           # also re-run prep.mjs
    node render.mjs --preview suzuka villeneuve   # build/preview.html to look at

## Per-circuit settings: circuits.json

Keys are Jolpica circuitIds. Fields:
- `outline`: the bacinger file name in `outlines/` (required)
- `file`: output name, kebab-case like the backdrops (required)
- `water`, `landmark`: from the earlier table-model style, currently not drawn
- `yaw`: optional fixed turn in degrees for the render; without it the angle that fills the frame best is chosen

## Credits

Track outlines: bacinger/f1-circuits, MIT licence (see `outlines/LICENSE-bacinger-f1-circuits.md`).
A credit line for it should appear somewhere public (e.g. the website's credits page).

## Still to do

- Landmarks, if wanted, in the new style
- Optional "fly the lap" clip for a video slide
