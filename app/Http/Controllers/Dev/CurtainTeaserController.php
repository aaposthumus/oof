<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use App\Support\Races\Artwork;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * A local test page for the curtain teaser (/dev/curtain-teaser): the closed
 * curtain of the race page with the flag-waver's outline as a soft shadow
 * on the fabric, in three variants, for four flag-wavers. Only reachable
 * when the app runs locally; nothing on the race page uses it yet.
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
                'flagX' => self::flagX($circuit),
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
     * Where the top of the flag is, as a share of the image's width: the
     * middle of the highest part of the outline (the raised flag is the
     * highest point of every flag-waver). 0.5 without a mask.
     */
    public static function flagX(string $circuit): float
    {
        $path = self::maskPath($circuit);
        $mask = $path === null ? false : @imagecreatefrompng($path);

        if ($mask === false) {
            return 0.5;
        }

        $width = 200;
        $height = (int) round(imagesy($mask) * $width / imagesx($mask));
        $sample = imagecreatetruecolor($width, $height);
        imagecopyresampled($sample, $mask, 0, 0, 0, 0, $width, $height, imagesx($mask), imagesy($mask));

        for ($y = 0; $y < $height; $y++) {
            $xs = array_values(array_filter(range(0, $width - 1), fn (int $x): bool => (imagecolorat($sample, $x, $y) & 0xFF) > 128));

            if ($xs !== []) {
                $band = [];

                for ($row = $y; $row < min($height, $y + 6); $row++) {
                    foreach (range(0, $width - 1) as $x) {
                        if ((imagecolorat($sample, $x, $row) & 0xFF) > 128) {
                            $band[] = $x;
                        }
                    }
                }

                return round((array_sum($band) / count($band) + 0.5) / $width, 3);
            }
        }

        return 0.5;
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
