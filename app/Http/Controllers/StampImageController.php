<?php

namespace App\Http\Controllers;

use App\Achievements\Stamps\StampArt;
use App\Models\Achievement;
use App\Support\Races\ArtResizer;
use App\Support\Races\StampLocks;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * A stamp's art for the public pages, framed for the stamp window and
 * resized to WebP. Only for stamps unlocked in the current season: a locked
 * stamp shows no art anywhere, also not by its address.
 */
class StampImageController extends Controller
{
    public function __invoke(Achievement $achievement, int $width, StampArt $art, StampLocks $locks, ArtResizer $resizer): BinaryFileResponse
    {
        abort_unless(in_array($width, config('races.art_widths'), true) && $locks->isUnlocked($achievement->id), 404);

        $source = $art->pathFor($achievement);
        abort_if($source === null, 404);

        return response()->file($resizer->resized($art->framed($source), $width), [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
