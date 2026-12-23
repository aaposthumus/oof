<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cast page text, per season
    |--------------------------------------------------------------------------
    |
    | Headline and intro of the Cast page; no numbers in them (the overline
    | counts the drivers from the data).
    |
    */

    'seasons' => [
        2026 => ['headline' => 'Meet the cardboard cast', 'intro' => 'Every driver on the grid, in a homemade car of his own.'],
        2027 => ['headline' => 'Meet the cardboard cast', 'intro' => 'Every driver on the grid, in a homemade car of his own.'],
    ],

    'default_text' => ['headline' => 'Meet the cardboard cast', 'intro' => 'Every driver on the grid, in a homemade car of his own.'],

    /*
    |--------------------------------------------------------------------------
    | Racing numbers for the upcoming season
    |--------------------------------------------------------------------------
    |
    | Season => Jolpica driver id => number. Used by the Cast page only while
    | that season has no line-up yet (the page then shows the latest season's
    | drivers in its place); ignored as soon as the season has its own data.
    | Only list drivers whose number differs from the one they last raced.
    |
    | 2027: these are all the differences from 2026, checked against the
    | published 2027 entry list, which also confirms Câmara's 50.
    |
    */

    'numbers' => [
        2027 => [
            'norris' => 4,
            'antonelli' => 12,
            'rafael_camara' => 50,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Also starring
    |--------------------------------------------------------------------------
    |
    | Characters show from their first appearance in a post, which the
    | posting pipeline will record. Until that pipeline exists, these show.
    |
    */

    'characters_shown_before_pipeline' => ['rufus-oofley', 'nora-stampfield'],

    /*
    |--------------------------------------------------------------------------
    | Trophy cabinet
    |--------------------------------------------------------------------------
    |
    | Stands per shelf on desktop (a new shelf starts when one is full);
    | mobile shows half as many per shelf.
    |
    */

    'stands_per_shelf' => 6,

];
