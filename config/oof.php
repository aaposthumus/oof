<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Going live
    |--------------------------------------------------------------------------
    |
    | Until the site is live, "/" shows the pre-launch holding page with a
    | countdown to the reveal. The reveal moment is a local time in the
    | given timezone.
    |
    */

    'site_live' => (bool) env('OOF_SITE_LIVE', false),

    'reveal_at' => env('OOF_REVEAL_AT', '2027-02-25 18:00'),

    'reveal_timezone' => env('OOF_REVEAL_TIMEZONE', 'Europe/Amsterdam'),

    /*
    |--------------------------------------------------------------------------
    | Social links
    |--------------------------------------------------------------------------
    |
    | The social networks the site footer and the holding page link to, in
    | the order they are shown. Only enabled links appear; both lay out any
    | number from one to five. The handle is shown on the holding page's
    | buttons and left out when empty.
    |
    */

    'social_links' => [
        ['label' => 'Instagram', 'url' => 'https://www.instagram.com/oof.one', 'handle' => '@oof.one', 'enabled' => true],
        ['label' => 'Facebook', 'url' => 'https://www.facebook.com/theoofone', 'handle' => '/theoofone', 'enabled' => false],
        ['label' => 'TikTok', 'url' => '#', 'handle' => '', 'enabled' => false],
        ['label' => 'X', 'url' => '#', 'handle' => '', 'enabled' => false],
        ['label' => 'Threads', 'url' => 'https://www.threads.net/@oof.one', 'handle' => '@oof.one', 'enabled' => false],
    ],

];
