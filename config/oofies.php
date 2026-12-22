<?php

return [

    /*
    |--------------------------------------------------------------------------
    | The Oofies page text, per season
    |--------------------------------------------------------------------------
    |
    | Headline and intro of the Oofies page, written once per season; no
    | numbers in them. pending shows instead of the Oofies until the season
    | has them (they are decided once its final race is final).
    |
    */

    'seasons' => [
        2027 => ['headline' => 'The Oofies of 2027', 'intro' => 'The season\'s own awards: one shelf for glory, one for OOF.', 'pending' => 'The Oofies are awarded after the final race.'],
        2026 => ['headline' => 'The Oofies of 2026', 'intro' => 'The season\'s own awards: one shelf for glory, one for OOF.', 'pending' => 'The Oofies are awarded after the final race.'],
        2025 => ['headline' => 'The Oofies of 2025', 'intro' => 'The season\'s own awards: one shelf for glory, one for OOF.', 'pending' => 'The Oofies are awarded after the final race.'],
        2024 => ['headline' => 'The Oofies of 2024', 'intro' => 'The season\'s own awards: one shelf for glory, one for OOF.', 'pending' => 'The Oofies are awarded after the final race.'],
        2023 => ['headline' => 'The Oofies of 2023', 'intro' => 'The season\'s own awards: one shelf for glory, one for OOF.', 'pending' => 'The Oofies are awarded after the final race.'],
    ],

    'default_text' => ['headline' => 'The Oofies', 'intro' => 'The season\'s own awards: one shelf for glory, one for OOF.', 'pending' => 'The Oofies are awarded after the final race.'],

    /*
    |--------------------------------------------------------------------------
    | Locked cards
    |--------------------------------------------------------------------------
    |
    | What a locked Oofie card says, by why it is locked: not yet won in the
    | current season (the StampLocks rule), a manual Oofie not awarded yet
    | (Fastest Food), or nobody won it that season.
    |
    */

    'locked' => [
        'locked' => 'Locked until it\'s earned this season',
        'not_awarded' => 'Not awarded yet',
        'nobody' => 'Nobody won it this season',
    ],

];
