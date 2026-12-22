<?php

namespace App\Support\Races;

/**
 * Where the figure sits in a character image (FigureBounds), in image
 * pixels with right and bottom included, for showing every figure at the
 * same width with its feet on one baseline (the cast plate's CSS).
 */
class FigureBox
{
    public function __construct(
        public readonly int $left,
        public readonly int $top,
        public readonly int $right,
        public readonly int $bottom,
        public readonly int $imageWidth,
        public readonly int $imageHeight,
    ) {}

    /**
     * The box as CSS custom properties, each a share of the image: the
     * figure's width and height (both over the image's width, the unit the
     * CSS scales by), its centre from the left, and its feet from the top.
     */
    public function style(): string
    {
        $share = fn (float $value): string => rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');

        return implode('; ', [
            '--figure-width: '.$share(($this->right - $this->left + 1) / $this->imageWidth),
            '--figure-height: '.$share(($this->bottom - $this->top + 1) / $this->imageWidth),
            '--figure-centre: '.$share(($this->left + $this->right + 1) / 2 / $this->imageWidth),
            '--figure-feet: '.$share(($this->bottom + 1) / $this->imageHeight),
        ]);
    }
}
