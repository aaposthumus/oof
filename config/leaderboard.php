<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Leaderboard text, per season
    |--------------------------------------------------------------------------
    |
    | Headline and intro of the leaderboard, written once per season; no
    | numbers in them (the overline adds "after round N · place" or
    | "before round 1" from the data). The intro always shows; before_start
    | goes in front of it only before round 1.
    |
    */

    'seasons' => [
        2027 => ['headline' => "Who's been the most OOF so far?", 'before_start' => 'Everyone starts on zero.', 'intro' => 'Only OOF stamps count towards the OOFscore. Glory stamps are honours and carry no points.'],
        2026 => ['headline' => 'Who was the most OOF in 2026?', 'before_start' => 'Everyone starts on zero.', 'intro' => 'Only OOF stamps count towards the OOFscore. Glory stamps are honours and carry no points.'],
        2025 => ['headline' => 'Who was the most OOF in 2025?', 'before_start' => 'Everyone starts on zero.', 'intro' => 'Only OOF stamps count towards the OOFscore. Glory stamps are honours and carry no points.'],
        2024 => ['headline' => 'Who was the most OOF in 2024?', 'before_start' => 'Everyone starts on zero.', 'intro' => 'Only OOF stamps count towards the OOFscore. Glory stamps are honours and carry no points.'],
        2023 => ['headline' => 'Who was the most OOF in 2023?', 'before_start' => 'Everyone starts on zero.', 'intro' => 'Only OOF stamps count towards the OOFscore. Glory stamps are honours and carry no points.'],
    ],

    'default_text' => ['headline' => "Who's been the most OOF so far?", 'before_start' => 'Everyone starts on zero.', 'intro' => 'Only OOF stamps count towards the OOFscore. Glory stamps are honours and carry no points.'],

];
