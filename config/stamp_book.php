<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Stamp Book text, per season
    |--------------------------------------------------------------------------
    |
    | Overline, headline and intro of the Stamp Book, written once per
    | season; no numbers in them (the page adds "after round N" to the
    | overline and counts the unlocked stamps from the data).
    |
    */

    'seasons' => [
        2027 => ['overline' => 'Stamp Book', 'headline' => 'Every stamp has its spot', 'intro' => 'Drivers unlock origami stamps for glorious and embarrassing moments. Each stamp type has a fixed spot in the book and stays locked until a driver earns it.'],
        2026 => ['overline' => 'Stamp Book', 'headline' => 'Every stamp has its spot', 'intro' => 'Drivers unlock origami stamps for glorious and embarrassing moments. Each stamp type has a fixed spot in the book and stays locked until a driver earns it.'],
        2025 => ['overline' => 'Stamp Book', 'headline' => 'Every stamp has its spot', 'intro' => 'Drivers unlock origami stamps for glorious and embarrassing moments. Each stamp type has a fixed spot in the book and stays locked until a driver earns it.'],
        2024 => ['overline' => 'Stamp Book', 'headline' => 'Every stamp has its spot', 'intro' => 'Drivers unlock origami stamps for glorious and embarrassing moments. Each stamp type has a fixed spot in the book and stays locked until a driver earns it.'],
        2023 => ['overline' => 'Stamp Book', 'headline' => 'Every stamp has its spot', 'intro' => 'Drivers unlock origami stamps for glorious and embarrassing moments. Each stamp type has a fixed spot in the book and stays locked until a driver earns it.'],
    ],

    'default_text' => ['overline' => 'Stamp Book', 'headline' => 'Every stamp has its spot', 'intro' => 'Drivers unlock origami stamps for glorious and embarrassing moments. Each stamp type has a fixed spot in the book and stays locked until a driver earns it.'],

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    |
    | Spots per page of the book (desktop shows two pages side by side as a
    | spread). Glory, OOF and the Safety Car each start on a new page.
    |
    */

    'spots_per_page' => 12,

    /*
    | "Who has it most" in the stamp overlay: this many earners (mobile
    | shows the first three).
    */

    'most_shown' => 5,

];
