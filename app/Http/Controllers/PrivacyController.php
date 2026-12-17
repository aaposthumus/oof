<?php

namespace App\Http\Controllers;

use App\Support\CookieConsent;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;

/**
 * The privacy page. Its text lives in the view; the site owner, the
 * last-updated date and whether Analytics is in use (a measurement
 * id, see CookieConsent) come from config/oof.php.
 */
class PrivacyController extends Controller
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

    public function __invoke(): View
    {
        return view('privacy', [
            'sections' => self::SECTIONS,
            'ownerName' => trim((string) config('oof.privacy.owner_name')),
            'updatedAt' => CarbonImmutable::parse(config('oof.privacy.updated_at'))->locale('en')->translatedFormat('j F Y'),
            'analyticsEnabled' => CookieConsent::analyticsEnabled(),
            'contactUrl' => Route::has('contact') ? route('contact') : '#',
        ]);
    }
}
