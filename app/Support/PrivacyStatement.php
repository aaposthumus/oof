<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * What the privacy text needs to render (privacy.article), on the privacy
 * page and in the holding page's popup. The text lives in the view; the site
 * owner, the last-updated date and whether Analytics is in use (a
 * measurement id, see CookieConsent) come from config/oof.php.
 */
class PrivacyStatement
{
    /**
     * @var array<string, string>
     */
    private const array SECTIONS = [
        'who-we-are' => 'Who we are',
        'what-we-collect' => 'What we collect',
        'why-we-collect-it' => 'Why we collect it',
        'how-long-we-keep-it' => 'How long we keep it',
        'cookies-and-your-choices' => 'Cookies and your choices',
        'questions' => 'Questions',
    ];

    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return [
            'sections' => self::SECTIONS,
            'ownerName' => trim((string) config('oof.privacy.owner_name')),
            'updatedAt' => CarbonImmutable::parse(config('oof.privacy.updated_at'))->locale('en')->translatedFormat('j F Y'),
            'analyticsEnabled' => CookieConsent::analyticsEnabled(),
            'contactUrl' => route('contact'),
        ];
    }
}
