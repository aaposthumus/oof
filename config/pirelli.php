<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pirelli press releases: tyre nomination suggestions
    |--------------------------------------------------------------------------
    |
    | Pirelli announces the three dry compounds of each Grand Prix on
    | press.pirelli.com. Its news feed holds the full text of the latest 50
    | releases, so a daily run needs one request. robots.txt allows everything
    | except searches, with a crawl delay of 5 seconds. Only the C-numbers,
    | the release's address, title and dates are stored, never its text.
    | What is read is a suggestion until confirmed in the admin.
    |
    |
    | From the production server press.pirelli.com answers 403, so the
    | scheduled run is off and nominations are entered in the admin. The
    | command can be run by hand whatever this setting is.
    |
    */

    'suggestions_enabled' => (bool) env('PIRELLI_SUGGESTIONS_ENABLED', false),

    'base_url' => env('PIRELLI_BASE_URL', 'https://press.pirelli.com'),

    'feed_path' => '/tagfeed/en/tags/news',

    'user_agent' => 'OOFONE/1.0 theoofone.com',

    'min_request_interval_ms' => 5_000,

    'connect_timeout' => 5,

    'timeout' => 30,

    'retry_backoff_seconds' => [30, 120],

    /*
    | A release names races of the coming months: it is matched against the
    | rounds held within this many days after it was published.
    */
    'horizon_days' => 150,

    /*
    | Place names Pirelli uses for a circuit, besides its locality and the
    | round's names, keyed by Jolpica circuit ID. Matched as whole words.
    */
    'place_names' => [
        'interlagos' => ['Interlagos'],
        'monaco' => ['Monte-Carlo'],
        'marina_bay' => ['Singapore'],
        'losail' => ['Qatar'],
        'sepang' => ['Sepang'],
        'rodriguez' => ['Mexico'],
        'madring' => ['Madring'],
        'catalunya' => ['Catalunya'],
        'spa' => ['Spa-Francorchamps'],
        'red_bull_ring' => ['Red Bull Ring'],
        'americas' => ['Circuit of the Americas'],
        'yas_marina' => ['Yas Marina'],
    ],

    /*
    | Names Pirelli puts before "Grand Prix" for a circuit, besides the
    | round's own, e.g. "the Mexican Grand Prix". Matched only in a sentence
    | that says "Grand Prix" or "Grands Prix".
    */
    'race_names' => [
        'rodriguez' => ['Mexican'],
        'interlagos' => ['São Paulo', 'Brazilian'],
    ],

];
