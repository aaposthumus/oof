<?php

namespace App\Support\Races;

use GdImage;

/**
 * The square around a driver's head and helmet in his identity portrait,
 * for his round headshot. Every helmet has the same near-black visor, so
 * the square is centred on the visor and sized from its width: every
 * helmet comes out the same size and centred, whatever sits on it or
 * beside it (a hat, a mane, a raised hand). Without a visor to be found,
 * the helmet is taken as the top of the figure on its plain background
 * (the colour of the corners). Where the square reaches past the
 * portrait's edge (a helmet at the very top), that part is filled with
 * the background colour.
 */
class HeadshotCrop
{
    /**
     * Part of the cached copies' names (with the portrait's season folder):
     * raise it when the crop changes, so every headshot is cut again.
     */
    public const int VERSION = 4;

    /**
     * Pixels further from the background colour than this (sum of the RGB
     * differences) belong to the figure.
     */
    private const int THRESHOLD = 60;

    /**
     * The helmet is looked for in this top part of the figure, above the
     * shoulders and the car.
     */
    private const float HELMET_BAND = 0.3;

    /**
     * The head (helmet included) is roughly this part of the figure's height.
     */
    private const float HEAD_SHARE = 0.42;

    /**
     * Room around the head: the square's side over the head's size.
     */
    private const float MARGIN = 1.6;

    /**
     * Visor pixels: no RGB channel above this.
     */
    private const int VISOR_DARKNESS = 45;

    /**
     * A visor is at least this share of the portrait's width wide, at least
     * this many times as wide as it is high, and fills at least this share
     * of its box.
     */
    private const float VISOR_MIN_WIDTH = 0.15;

    private const float VISOR_MIN_FLATNESS = 1.6;

    private const float VISOR_MIN_FILL = 0.3;

    /**
     * The square's side over the visor's width, and how far its centre sits
     * above the visor's centre (in visor widths): the visor is in the lower
     * half of the helmet.
     */
    private const float VISOR_SQUARE = 2.1;

    private const float VISOR_LIFT = 0.05;

    /**
     * The portrait is sampled at this size to find the figure.
     */
    private const int SAMPLE = 200;

    /**
     * The headshot as a new square image, before resizing.
     */
    public static function cut(GdImage $image): GdImage
    {
        $crop = self::of($image);
        $square = imagecreatetruecolor($crop['size'], $crop['size']);
        imagefill($square, 0, 0, $crop['background']);

        $sourceX = max(0, $crop['x']);
        $sourceY = max(0, $crop['y']);
        $width = min(imagesx($image), $crop['x'] + $crop['size']) - $sourceX;
        $height = min(imagesy($image), $crop['y'] + $crop['size']) - $sourceY;
        imagecopy($square, $image, $sourceX - $crop['x'], $sourceY - $crop['y'], $sourceX, $sourceY, $width, $height);

        return $square;
    }

    /**
     * The square, in portrait pixels; x and y may lie outside the portrait.
     *
     * @return array{x: int, y: int, size: int, background: int}
     */
    public static function of(GdImage $image): array
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::SAMPLE / max($width, $height));
        $sampleWidth = max(1, (int) round($width * $scale));
        $sampleHeight = max(1, (int) round($height * $scale));

        $sample = imagecreatetruecolor($sampleWidth, $sampleHeight);
        imagecopyresampled($sample, $image, 0, 0, 0, 0, $sampleWidth, $sampleHeight, $width, $height);

        $background = self::background($sample, $sampleWidth, $sampleHeight);
        $rows = [];

        for ($y = 0; $y < $sampleHeight; $y++) {
            for ($x = 0; $x < $sampleWidth; $x++) {
                if (self::isFigure(imagecolorat($sample, $x, $y), $background)) {
                    $rows[$y] = [min($rows[$y][0] ?? $x, $x), max($rows[$y][1] ?? $x, $x)];
                }
            }
        }

        $backgroundColour = ($background[0] << 16) | ($background[1] << 8) | $background[2];
        $visor = self::visor($sample, $sampleWidth, $sampleHeight);

        if ($visor !== null) {
            $size = (int) min(round(($visor['right'] - $visor['left'] + 1) / $scale * self::VISOR_SQUARE), max($width, $height));
            $centreX = ($visor['left'] + $visor['right'] + 1) / 2 / $scale;
            $centreY = ($visor['top'] + $visor['bottom'] + 1) / 2 / $scale - $size / self::VISOR_SQUARE * self::VISOR_LIFT;

            return [
                'x' => (int) round($centreX - $size / 2),
                'y' => (int) round($centreY - $size / 2),
                'size' => $size,
                'background' => $backgroundColour,
            ];
        }

        if ($rows === []) {
            $size = min($width, $height);

            return ['x' => intdiv($width - $size, 2), 'y' => 0, 'size' => $size, 'background' => $backgroundColour];
        }

        $top = min(array_keys($rows));
        $figureHeight = max(array_keys($rows)) - $top + 1;
        $band = array_filter($rows, fn (int $y): bool => $y < $top + max(1, $figureHeight * self::HELMET_BAND), ARRAY_FILTER_USE_KEY);
        $left = min(array_column($band, 0));
        $right = max(array_column($band, 1));

        $head = max($right - $left + 1, $figureHeight * self::HEAD_SHARE) / $scale;
        $size = (int) min(round($head * self::MARGIN), max($width, $height));
        $centreX = ($left + $right + 1) / 2 / $scale;
        $centreY = ($top / $scale) + $head / 2;

        return [
            'x' => (int) round($centreX - $size / 2),
            'y' => (int) round($centreY - $size / 2),
            'size' => $size,
            'background' => $backgroundColour,
        ];
    }

    /**
     * The visor's box in sample pixels: the largest patch of near-black
     * pixels that is wide, flat and solid enough to be one, or null.
     *
     * @return array{left: int, top: int, right: int, bottom: int}|null
     */
    private static function visor(GdImage $sample, int $width, int $height): ?array
    {
        $dark = [];

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $colour = imagecolorat($sample, $x, $y);

                if (max(($colour >> 16) & 0xFF, ($colour >> 8) & 0xFF, $colour & 0xFF) <= self::VISOR_DARKNESS) {
                    $dark[$y * $width + $x] = true;
                }
            }
        }

        $seen = [];
        $best = null;

        foreach (array_keys($dark) as $start) {
            if (isset($seen[$start])) {
                continue;
            }

            $seen[$start] = true;
            $stack = [$start];
            $patch = ['pixels' => 0, 'left' => $width, 'top' => $height, 'right' => -1, 'bottom' => -1];

            while ($stack !== []) {
                $point = array_pop($stack);
                $x = $point % $width;
                $y = intdiv($point, $width);
                $patch = [
                    'pixels' => $patch['pixels'] + 1,
                    'left' => min($patch['left'], $x),
                    'top' => min($patch['top'], $y),
                    'right' => max($patch['right'], $x),
                    'bottom' => max($patch['bottom'], $y),
                ];

                foreach ([$x > 0 ? $point - 1 : null, $x < $width - 1 ? $point + 1 : null, $point - $width, $point + $width] as $next) {
                    if ($next !== null && isset($dark[$next]) && ! isset($seen[$next])) {
                        $seen[$next] = true;
                        $stack[] = $next;
                    }
                }
            }

            $patchWidth = $patch['right'] - $patch['left'] + 1;
            $patchHeight = $patch['bottom'] - $patch['top'] + 1;
            $isVisor = $patchWidth >= $width * self::VISOR_MIN_WIDTH
                && $patchWidth >= $patchHeight * self::VISOR_MIN_FLATNESS
                && $patch['pixels'] >= $patchWidth * $patchHeight * self::VISOR_MIN_FILL;

            if ($isVisor && $patch['pixels'] > ($best['pixels'] ?? 0)) {
                $best = $patch;
            }
        }

        return $best === null ? null : array_diff_key($best, ['pixels' => true]);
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

    /**
     * @param  array{0: int, 1: int, 2: int}  $background
     */
    private static function isFigure(int $colour, array $background): bool
    {
        return abs((($colour >> 16) & 0xFF) - $background[0])
            + abs((($colour >> 8) & 0xFF) - $background[1])
            + abs(($colour & 0xFF) - $background[2]) > self::THRESHOLD;
    }
}
