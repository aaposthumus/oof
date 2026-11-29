<?php

return [

    /*
    |--------------------------------------------------------------------------
    | FIA documents: Pirelli's tyre nominations
    |--------------------------------------------------------------------------
    |
    | The FIA publishes Pirelli's preview for each Grand Prix as a PDF among
    | the event documents, a few days before the race. Its compound table
    | names the hard, medium and soft C-numbers. robots.txt asks for 10
    | seconds between requests.
    |
    | The FIA's website terms (fia.com/file/83930/download, sections 3.5 and
    | 3.9) forbid reproducing or using its content and championship data
    | without written consent, so the reader is off and no data rests on FIA
    | documents: nominations come from Pirelli's own announcements instead.
    | Keep it off unless the FIA gives written consent.
    |
    */

    'tyre_nominations_enabled' => (bool) env('FIA_TYRE_NOMINATIONS_ENABLED', false),

    'base_url' => env('FIA_BASE_URL', 'https://www.fia.com'),

    'championship_path' => '/documents/championships/fia-formula-one-world-championship-14',

    'user_agent' => 'OOFONE/1.0 theoofone.com',

    'min_request_interval_ms' => 10_000,

    'connect_timeout' => 5,

    'timeout' => 30,

    'retry_backoff_seconds' => [30, 120],

    /*
    | The daily run looks for the rounds whose race is today or within this
    | many days and that have no nomination yet.
    */
    'race_week_days' => 6,

    /*
    | Tools that turn a PDF into text, tried in order: poppler's pdftotext,
    | then Ghostscript. One of them must be installed on the server.
    */
    'pdf_to_text' => ['pdftotext', 'gs'],

    /*
    | The FIA's event names, where they differ from both our round name and
    | Jolpica's race name, keyed by either of those.
    */
    'event_names' => [
        'Brazilian Grand Prix' => 'São Paulo Grand Prix',
        'Barcelona Grand Prix' => 'Barcelona-Catalunya Grand Prix',
        'Mexican Grand Prix' => 'Mexico City Grand Prix',
    ],

];
