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
    | pages_visible: lets visitors see every page behind the site.live
    | middleware (and the home page at /home) before the site is live, to
    | build and check them. Off, those pages send visitors to the holding
    | page. Keep it off in production until launch.
    |
    */

    'site_live' => (bool) env('OOF_SITE_LIVE', false),

    'pages_visible' => (bool) env('OOF_PAGES_VISIBLE', false),

    'reveal_at' => env('OOF_REVEAL_AT', '2027-02-25 18:00'),

    'reveal_timezone' => env('OOF_REVEAL_TIMEZONE', 'Europe/Amsterdam'),

    /*
    |--------------------------------------------------------------------------
    | Privacy page
    |--------------------------------------------------------------------------
    |
    | The name of whoever runs the site, shown under "Who we are" when set,
    | and the date the page was last changed (Y-m-d).
    |
    */

    'privacy' => [
        'owner_name' => env('OOF_PRIVACY_OWNER_NAME', ''),
        'updated_at' => env('OOF_PRIVACY_UPDATED_AT', '2026-12-14'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Contact form
    |--------------------------------------------------------------------------
    |
    | Where contact form messages are emailed. Nothing is stored; when this
    | is empty a message is only logged as not sent.
    |
    */

    'contact_to' => env('OOF_CONTACT_TO', ''),

    /*
    |--------------------------------------------------------------------------
    | Analytics
    |--------------------------------------------------------------------------
    |
    | The Google Analytics 4 measurement id ("G-…"). Empty, or not a valid
    | id, means no analytics at all: no cookie banner, no consent script,
    | no Google tag, and the privacy page leaves Google Analytics out.
    | With an id, the tag only loads after the visitor accepts analytics.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Headlines
    |--------------------------------------------------------------------------
    |
    | Where the short mail goes when a generated race headline goes live.
    | Empty: the contact address (contact_to). Claude itself is configured in
    | services.anthropic.
    |
    */

    'headlines' => [
        'notify_to' => env('OOF_HEADLINES_NOTIFY_TO', ''),
    ],

    'analytics' => [
        'measurement_id' => (string) env('GA_MEASUREMENT_ID', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Social links
    |--------------------------------------------------------------------------
    |
    | The social networks the site footer, the holding page and the About
    | page link to, in the order they are shown. Only enabled links appear;
    | all three lay out any number of them. The handle is shown on the
    | holding page's buttons and the About page, and left out when empty.
    | Facebook stays off until the Page exists.
    |
    */

    'social_links' => [
        ['label' => 'Instagram', 'url' => 'https://www.instagram.com/oof.one', 'handle' => '@oof.one', 'enabled' => true],
        ['label' => 'Facebook', 'url' => 'https://www.facebook.com/theoofone', 'handle' => '/theoofone', 'enabled' => false],
        ['label' => 'TikTok', 'url' => '#', 'handle' => '', 'enabled' => false],
        ['label' => 'X', 'url' => '#', 'handle' => '', 'enabled' => false],
        ['label' => 'Threads', 'url' => 'https://www.threads.net/@oof.one', 'handle' => '@oof.one', 'enabled' => true],
        ['label' => 'YouTube', 'url' => '#', 'handle' => '', 'enabled' => false],
    ],

];
