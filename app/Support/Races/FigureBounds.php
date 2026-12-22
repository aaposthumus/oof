<?php

namespace App\Support\Races;

use GdImage;

/**
 * The box around the figure in a character image: a figure (driver, car,
 * props) on a plain light background with a soft grey floor shadow under
 * it. The background is the colour of the corners. The box's bottom is
 * the lowest part of the figure that stands on the floor (the feet, or a
 * wheel or prop on the floor), so figures can share one baseline; the
 * floor shadow is left out, both below and beside the feet.
 */
class FigureBounds
{
    /**
     * Pixels further from the background colour than this (sum of the RGB
     * differences) are drawn: the figure, or its shadow.
     */
    private const int THRESHOLD = 45;

    /**
     * A drawn pixel this close to grey (highest minus lowest RGB channel)
     * and at least this light may be floor shadow: shoes, tyres and the
     * figure's colours are darker or more colourful.
     */
    private const int SHADOW_CHROMA = 14;

    private const int SHADOW_LIGHTNESS = 110;

    /**
     * Just above the feet, within this share of the image's height, shadow
     * tones are not counted: the floor shadow reaches up beside the feet.
     * Higher up they are part of the figure (grey sunglasses, a hammer).
     */
    private const float FLOOR_BAND = 0.07;

    /**
     * A row or column counts as figure from this many figure pixels on it,
     * so a stray speck does not stretch the box.
     */
    private const int MIN_PIXELS = 2;

    /**
     * The image is sampled at this size to find the figure.
     */
    private const int SAMPLE = 640;

    /**
     * The figure's box in image pixels (right and bottom included), or null
     * for an image with nothing on it.
     *
     * @return array{left: int, top: int, right: int, bottom: int}|null
     */
    public static function of(GdImage $image): ?array
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::SAMPLE / max($width, $height));
        $sampleWidth = max(1, (int) round($width * $scale));
        $sampleHeight = max(1, (int) round($height * $scale));

        $sample = imagecreatetruecolor($sampleWidth, $sampleHeight);
        imagecopyresampled($sample, $image, 0, 0, 0, 0, $sampleWidth, $sampleHeight, $width, $height);

        $background = self::background($sample, $sampleWidth, $sampleHeight);

        /** @var array<int, array<int, bool>> $drawn row => column => whether it is a shadow tone */
        $drawn = [];

        for ($y = 0; $y < $sampleHeight; $y++) {
            for ($x = 0; $x < $sampleWidth; $x++) {
                $colour = imagecolorat($sample, $x, $y);
                $rgb = [($colour >> 16) & 0xFF, ($colour >> 8) & 0xFF, $colour & 0xFF];

                if (abs($rgb[0] - $background[0]) + abs($rgb[1] - $background[1]) + abs($rgb[2] - $background[2]) > self::THRESHOLD) {
                    $drawn[$y][$x] = max($rgb) - min($rgb) <= self::SHADOW_CHROMA && array_sum($rgb) / 3 >= self::SHADOW_LIGHTNESS;
                }
            }
        }

        $feet = null;

        for ($y = $sampleHeight - 1; $y >= 0 && $feet === null; $y--) {
            if (count(array_filter($drawn[$y] ?? [], fn (bool $shadowTone): bool => ! $shadowTone)) >= self::MIN_PIXELS) {
                $feet = $y;
            }
        }

        if ($feet === null) {
            return null;
        }

        $floorBand = $feet - $sampleHeight * self::FLOOR_BAND;
        $rows = [];
        $columns = [];

        foreach ($drawn as $y => $pixels) {
            if ($y > $feet) {
                continue;
            }

            foreach ($pixels as $x => $shadowTone) {
                if (! $shadowTone || $y <= $floorBand) {
                    $rows[$y] = ($rows[$y] ?? 0) + 1;
                    $columns[$x] = ($columns[$x] ?? 0) + 1;
                }
            }
        }

        $rows = array_keys(array_filter($rows, fn (int $count): bool => $count >= self::MIN_PIXELS));
        $columns = array_keys(array_filter($columns, fn (int $count): bool => $count >= self::MIN_PIXELS));

        return [
            'left' => (int) floor(min($columns) / $scale),
            'top' => (int) floor(min($rows) / $scale),
            'right' => min($width - 1, (int) ceil((max($columns) + 1) / $scale) - 1),
            'bottom' => min($height - 1, (int) ceil(($feet + 1) / $scale) - 1),
        ];
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function background(GdImage $sample, int $width, int $height): array
    {
        $corners = array_map(
            fn (array $point): int => imagecolorat($sample, $point[0], $point[1]),
            [[0, 0], [$width - 1, 0], [0, $height - 1], [$width - 1, $height - 1]],
        );

        return [
            (int) round(array_sum(array_map(fn (int $colour): int => ($colour >> 16) & 0xFF, $corners)) / 4),
            (int) round(array_sum(array_map(fn (int $colour): int => ($colour >> 8) & 0xFF, $corners)) / 4),
            (int) round(array_sum(array_map(fn (int $colour): int => $colour & 0xFF, $corners)) / 4),
        ];
    }
}
