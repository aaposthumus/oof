<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use App\Support\Races\Artwork;
use Illuminate\Contracts\View\View;

/**
 * A local test page for the curtain teaser (/dev/curtain-teaser): the
 * race page's closed flag-waver curtain, with the flag-waver's outline
 * showing through as a backlit shadow, for four flag-wavers, with sliders
 * to tune it. Only reachable when the app runs locally.
 */
class CurtainTeaserController extends Controller
{
    /**
     * Jolpica circuitId => why it is on the test page.
     */
    public const array FLAG_WAVERS = [
        'bahrain' => 'low and round',
        'silverstone' => 'horns',
        'americas' => 'on its gantry',
        'monaco' => 'tentacles',
    ];

    public function __invoke(): View
    {
        abort_unless(app()->isLocal(), 404);

        return view('dev.curtain-teaser', [
            'flagWavers' => collect(self::FLAG_WAVERS)->map(fn (string $shape, string $circuit): array => [
                'circuit' => $circuit,
                'name' => config("races.flag_waver.names.{$circuit}") ?? $circuit,
                'shape' => $shape,
                'image' => Artwork::flagWaverOf($circuit),
                'shadow' => Artwork::flagWaverShadowOf($circuit),
            ])->values(),
        ]);
    }
}
