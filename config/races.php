<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Seasons
    |--------------------------------------------------------------------------
    |
    | /races shows the current season; /races/{year} the archive seasons from
    | first_archive_season up to the one before the current season. Earlier
    | seasons give a 404 (the OOFscore counts from 2023).
    |
    | A stamp not yet unlocked in the current season shows as a lock on the
    | archive pages (no name, no art).
    |
    */

    'current_season' => (int) env('OOF_CURRENT_SEASON', 2027),

    'first_archive_season' => 2023,

    /*
    | The headline and intro of the Races page, written once per season.
    */

    'seasons' => [
        2027 => ['headline' => 'Twenty-four weekends, one glue stick.', 'intro' => 'Each finished round has its own page with every stamp earned that weekend.'],
        2026 => ['headline' => 'Twenty-three weekends, one glue stick.', 'intro' => 'Each finished round has its own page with every stamp earned that weekend.'],
        2025 => ['headline' => 'Twenty-four weekends, one glue stick.', 'intro' => 'Each finished round has its own page with every stamp earned that weekend.'],
        2024 => ['headline' => 'Twenty-four weekends, one glue stick.', 'intro' => 'Each finished round has its own page with every stamp earned that weekend.'],
        2023 => ['headline' => 'Twenty-two weekends, one glue stick.', 'intro' => 'Each finished round has its own page with every stamp earned that weekend.'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Flag-waver
    |--------------------------------------------------------------------------
    |
    | The curtain opens when the round's flag-waver post is published
    | (rounds.flag_waver_posted_at); without one, this many hours after the
    | race ends. names: the text of the flag-waver's name slot per circuit
    | (Jolpica circuitId), shown once revealed: the species only, no custom
    | names. The image is characters/flag-wavers/<circuit>.png.
    |
    */

    'flag_waver' => [
        'reveal_after_hours' => 2,
        'names' => [
            'bahrain' => 'the dugong',
            'jeddah' => 'the dromedary',
            'albert_park' => 'the platypus',
            'suzuka' => 'the red-crowned crane',
            'shanghai' => 'the golden pheasant',
            'miami' => 'the American alligator',
            'villeneuve' => 'the groundhog and the moose',
            'monaco' => 'the octopus',
            'portimao' => 'the Mediterranean chameleon',
            'silverstone' => 'the Highland cow',
            'red_bull_ring' => 'the Lipizzaner',
            'spa' => 'the wild boar piglet',
            'hungaroring' => 'the Racka sheep',
            'monza' => 'the water buffalo',
            'madring' => 'the Iberian lynx',
            'baku' => 'the goitered gazelle',
            'istanbul' => 'the Van cat',
            'marina_bay' => 'the lion',
            'americas' => 'the Mexican free-tailed bat',
            'rodriguez' => 'the axolotl',
            'interlagos' => 'the toco toucan',
            'vegas' => 'the Gila monster',
            'losail' => 'the Arabian oryx',
            'yas_marina' => 'the houbara bustard',
            'catalunya' => 'the Pyrenean chamois',
            'zandvoort' => 'the black-tailed godwit',
            'imola' => 'the crested porcupine',
            'ricard' => 'the Gallic rooster',
            'sepang' => 'the Malayan tapir',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Artwork
    |--------------------------------------------------------------------------
    |
    | Images are looked up by name under this folder; a missing one shows a
    | placeholder in the same frame. Served resized as WebP (widths below),
    | cached under cache_path.
    |
    |   backdrops/<circuit>.png         circuit backdrop (polaroids, hero)
    |   dioramas/<circuit>.png          track diorama
    |   headshots/team--<pun name>.png  team headshot, for team stamps
    |   headshots/safety-car.png        the Safety Car's headshot
    |   characters/drivers/<season>/<driver>.png
    |                                   the driver's identity portrait (Cast, driver
    |                                   page); his round headshot is cut from it
    |                                   automatically (head and helmet, centred)
    |   characters/drivers/<season>/<driver>--<pose>.png
    |                                   his other poses: victory, shocked, shrug,
    |                                   sheepish, birthday (Artwork::driverPose)
    |   characters/flag-wavers/<circuit>.png
    |                                   the flag-waver, revealed after the race
    |   characters/presenters/<name>.png and characters/extended-cast/<name>.png
    |                                   the supporting cast (characters.image)
    |
    | <circuit> is the Jolpica circuitId and <driver> the Jolpica driverId,
    | in kebab case (albert_park: albert-park); <pun name> is the team's pun
    | name of that season in kebab case (Alp & Away: alp-away). A real team
    | name never appears in a file name: a circuit whose id holds one is
    | renamed in art_circuit_names.
    | A driver without a nickname yet always shows the placeholder.
    |
    | <season> is the first season a driver image applies to (a new livery
    | goes in a new folder). Each file is looked up on its own (DriverArt):
    | for a page of season S, from the newest folder not later than S, else
    | from the earliest folder that has it; the folders are read from the
    | figure-boxes file below, so a new image shows once it is measured.
    |
    */

    'art_path' => resource_path('images/origami'),

    'art_circuit_names' => [
        'red_bull_ring' => 'bull-run-ring',
    ],

    'art_cache_path' => storage_path('app/private/art'),

    /*
    | The box around the figure in every driver image (all poses), so the
    | cast plates show every figure at the same width with the feet on one
    | baseline. Measured by `php artisan oof:figure-boxes` where the art is
    | (the Mac) and committed; production only reads it. After new or
    | changed driver art: run it again and commit the file. A box whose
    | image has since changed is not used (that figure is shown whole, as
    | before), and `oof:figure-boxes --check` lists them.
    */

    'figure_boxes_path' => resource_path('figure-boxes.json'),

    'art_widths' => [120, 240, 480, 800, 1280],

    /*
    |--------------------------------------------------------------------------
    | Track time zones
    |--------------------------------------------------------------------------
    |
    | Per Jolpica circuitId, for the no-JavaScript fallback ("15:00 local
    | time, Monaco"). A circuit missing here falls back to UTC.
    |
    */

    'circuit_timezones' => [
        'albert_park' => 'Australia/Melbourne',
        'americas' => 'America/Chicago',
        'bahrain' => 'Asia/Bahrain',
        'baku' => 'Asia/Baku',
        'catalunya' => 'Europe/Madrid',
        'hungaroring' => 'Europe/Budapest',
        'imola' => 'Europe/Rome',
        'interlagos' => 'America/Sao_Paulo',
        'istanbul' => 'Europe/Istanbul',
        'jeddah' => 'Asia/Riyadh',
        'losail' => 'Asia/Qatar',
        'madring' => 'Europe/Madrid',
        'marina_bay' => 'Asia/Singapore',
        'miami' => 'America/New_York',
        'monaco' => 'Europe/Monaco',
        'monza' => 'Europe/Rome',
        'portimao' => 'Europe/Lisbon',
        'red_bull_ring' => 'Europe/Vienna',
        'ricard' => 'Europe/Paris',
        'rodriguez' => 'America/Mexico_City',
        'sepang' => 'Asia/Kuala_Lumpur',
        'shanghai' => 'Asia/Shanghai',
        'silverstone' => 'Europe/London',
        'spa' => 'Europe/Brussels',
        'suzuka' => 'Asia/Tokyo',
        'vegas' => 'America/Los_Angeles',
        'villeneuve' => 'America/Toronto',
        'yas_marina' => 'Asia/Dubai',
        'zandvoort' => 'Europe/Amsterdam',
    ],

];
