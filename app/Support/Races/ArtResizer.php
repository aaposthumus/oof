<?php

namespace App\Support\Races;

use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Resizes a PNG to a width and saves it as WebP, keeping transparency;
 * with headshot, first cut to the square around the head (HeadshotCrop).
 * The copies are cached by the source's content, the crop (with the
 * season folder of a driver's portrait) and the width, so a new or
 * changed source is picked up without a rebuild.
 */
class ArtResizer
{
    public function resized(string $source, int $width, bool $headshot = false, ?int $season = null): string
    {
        $crop = $headshot ? '-headshot'.HeadshotCrop::VERSION.($season === null ? '' : "-{$season}") : '';
        $target = rtrim((string) config('races.art_cache_path'), '/').'/'.sha1_file($source).$crop."-{$width}.webp";

        if (is_file($target)) {
            return $target;
        }

        $image = @imagecreatefrompng($source);

        if ($image === false) {
            throw new RuntimeException("Cannot read the image {$source}.");
        }

        if ($headshot) {
            $image = HeadshotCrop::cut($image);
        }

        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);
        $width = min($width, $sourceWidth);
        $height = max(1, (int) round($sourceHeight * $width / $sourceWidth));

        $resized = imagecreatetruecolor($width, $height);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight);

        File::ensureDirectoryExists(dirname($target));
        $temporary = $target.'.'.getmypid().'.tmp';
        imagewebp($resized, $temporary, 82);
        rename($temporary, $target);

        return $target;
    }
}
