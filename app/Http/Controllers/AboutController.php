<?php

namespace App\Http\Controllers;

use App\Support\SocialLinks;
use Illuminate\Contracts\View\View;

/**
 * The About page. Its text lives in the view; the points per tier come from
 * the achievements engine (achievements.points.tiers), the social channels
 * from config/oof.php, and the credits follow docs/data-sources.md.
 */
class AboutController extends Controller
{
    private const string CC_BY_NC_SA = 'https://creativecommons.org/licenses/by-nc-sa/4.0/';

    private const string CC_BY = 'https://creativecommons.org/licenses/by/4.0/';

    /**
     * Every outside source the site and its posts use, as listed in
     * docs/data-sources.md. FIA documents are not used for data, so they are
     * not credited.
     *
     * @var list<array{name: string, url: string, use: string, licence: string|null, licence_url: string|null}>
     */
    private const array CREDITS = [
        [
            'name' => 'OpenF1',
            'url' => 'https://openf1.org',
            'use' => 'Session data since 2023: laps, pit stops, weather and race control.',
            'licence' => 'CC BY-NC-SA 4.0',
            'licence_url' => self::CC_BY_NC_SA,
        ],
        [
            'name' => 'Jolpica-F1',
            'url' => 'https://github.com/jolpica/jolpica-f1',
            'use' => 'Results, standings and calendar data since 1950.',
            'licence' => 'CC BY-NC-SA 4.0',
            'licence_url' => self::CC_BY_NC_SA,
        ],
        [
            'name' => 'MET Norway',
            'url' => 'https://api.met.no',
            'use' => 'Weather forecasts for race weekends. Data from MET Norway.',
            'licence' => 'CC BY 4.0',
            'licence_url' => self::CC_BY,
        ],
        [
            'name' => 'bacinger/f1-circuits',
            'url' => 'https://github.com/bacinger/f1-circuits',
            'use' => 'Track outlines.',
            'licence' => 'MIT licence',
            'licence_url' => null,
        ],
        [
            'name' => 'ARIS dataset',
            'url' => 'https://github.com/AnassNadeem/ARIS',
            'use' => 'Tyre nominations from 2023 to the 2026 Spanish Grand Prix, compiled by Muhammad Anas Nadeem.',
            'licence' => 'MIT licence',
            'licence_url' => null,
        ],
        [
            'name' => 'Pirelli',
            'url' => 'https://press.pirelli.com',
            'use' => 'Tyre nominations from the 2026 Azerbaijan Grand Prix on, from Pirelli\'s press releases.',
            'licence' => null,
            'licence_url' => null,
        ],
    ];

    public function __invoke(): View
    {
        /** @var array<string, int> $tiers */
        $tiers = config('achievements.points.tiers');

        return view('about', [
            'tierPoints' => collect($tiers)
                ->map(fn (int $points, string $tier): array => ['tier' => $tier, 'label' => ucfirst($tier), 'points' => $points])
                ->values()
                ->all(),
            'socialLinks' => SocialLinks::enabled(),
            'credits' => self::CREDITS,
        ]);
    }
}
