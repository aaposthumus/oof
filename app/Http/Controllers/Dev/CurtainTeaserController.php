<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use App\Support\Races\Artwork;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * A local test page for the curtain teaser (/dev/curtain-teaser): a
 * full-height closed curtain with the flag-waver's outline showing through
 * the fabric as a backlit shadow, for four flag-wavers. Only reachable when
 * the app runs locally; nothing on the race page uses it yet.
 *
 * The outline comes from the flag-waver's object mask, made by
 * bin/stamp-masks.py like the stamp masks (resources/stamp-masks/<model>/
 * <sha1 of the source>.png).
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

    public function index(): View
    {
        abort_unless(app()->isLocal(), 404);

        return view('dev.curtain-teaser', [
            'flagWavers' => collect(self::FLAG_WAVERS)->map(fn (string $shape, string $circuit): array => [
                'circuit' => $circuit,
                'name' => config("races.flag_waver.names.{$circuit}") ?? $circuit,
                'shape' => $shape,
                'hasMask' => self::maskPath($circuit) !== null,
                'mask' => route('dev.curtain-teaser.mask', ['circuit' => str_replace('_', '-', $circuit)]),
                'image' => Artwork::flagWaverOf($circuit),
            ])->values(),
        ]);
    }

    public function mask(string $circuit): BinaryFileResponse
    {
        abort_unless(app()->isLocal(), 404);

        $path = self::maskPath(str_replace('-', '_', $circuit));
        abort_if($path === null, 404);

        return response()->file($path, ['Content-Type' => 'image/png', 'Cache-Control' => 'no-cache']);
    }

    /**
     * The object mask of a circuit's flag-waver, when it has been made.
     */
    public static function maskPath(string $circuit): ?string
    {
        $source = Artwork::sourcePath('flag-wavers', str_replace('_', '-', $circuit));

        if (! is_file($source)) {
            return null;
        }

        $path = rtrim((string) config('stamps.background.mask.path'), '/').'/'.config('stamps.background.mask.model').'/'.sha1_file($source).'.png';

        return is_file($path) ? $path : null;
    }
}
