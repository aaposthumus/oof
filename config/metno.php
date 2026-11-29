<?php

return [

    /*
    |--------------------------------------------------------------------------
    | MET Norway Locationforecast
    |--------------------------------------------------------------------------
    |
    | The weather forecast for race start, from the Norwegian Meteorological
    | Institute. Free, also for commercial use, under NLOD 2.0 and CC BY 4.0
    | (credit "MET Norway"). Its terms (https://api.met.no/doc/TermsOfService)
    | require a User-Agent naming the app and a contact, coordinates of at
    | most 4 decimals, and caching: a forecast is not requested again before
    | its Expires time, and then with If-Modified-Since.
    |
    */

    'base_url' => env('METNO_BASE_URL', 'https://api.met.no/weatherapi/locationforecast/2.0'),

    /*
    | "complete" adds precipitation probability over "compact", but MET Norway
    | only has it for the Nordic area, so for F1 circuits it is usually empty.
    */
    'product' => 'complete',

    'user_agent' => 'OOFONE/1.0 theoofone.com',

    /*
    | Appended to the User-Agent. Required: without it nothing is requested.
    */
    'contact_email' => env('METNO_CONTACT_EMAIL'),

    'connect_timeout' => 5,

    'timeout' => 20,

    /*
    | The forecast reaches about 9 days ahead: hourly for the first 2 to 3
    | days, then in 6-hour steps. A race further away is not requested.
    */
    'horizon_days' => 9,

    /*
    | A cached forecast is kept this long past its Expires time, to ask again
    | with If-Modified-Since.
    */
    'cache_keep_hours' => 48,

    /*
    | Credit line for the website and posts.
    */
    'attribution' => 'Weather forecast: MET Norway',

];
