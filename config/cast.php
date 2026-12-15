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
