<?php

namespace App\Support\Races;

use GdImage;

/**
 * The square around a driver's head and helmet in his identity portrait,
 * for his round headshot. The portrait is a figure on a plain background:
 * the background is the colour of the corners, the helmet is the top of
 * the figure, and the square is centred on it with a little room around.
 * Where the square reaches past the portrait's edge (a helmet at the very
 * top), that part is filled with the background colour.
 */
class HeadshotCrop
{
    /**
     * Part of the cached copies' names: raise it when the crop changes, so
     * every headshot is cut again.
     */
    public const int VERSION = 2;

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
