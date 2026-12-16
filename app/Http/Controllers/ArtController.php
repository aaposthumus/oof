<?php

namespace App\Http\Controllers;

use App\Support\Races\ArtResizer;
use App\Support\Races\Artwork;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Artwork of the public pages (backdrops, dioramas, flag-wavers,
 * headshots, characters; see config races.art_path), resized to one of the
 * allowed widths and served as WebP. A driver's headshot is cut from his
 * identity portrait. The address carries a version of the source,
 * so it may be cached for good.
 */
class ArtController extends Controller
{
    public function __invoke(string $kind, int $width, string $name, ArtResizer $resizer): BinaryFileResponse
    {
        abort_unless(in_array($kind, Artwork::KINDS, true) && in_array($width, config('races.art_widths'), true), 404);

        $source = Artwork::sourcePath($kind, $name);
        abort_unless(is_file($source), 404);

        return response()->file($resizer->resized($source, $width, $kind === Artwork::DRIVER_HEADSHOTS), [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
