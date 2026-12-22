<?php

namespace App\Support\Races;

/**
 * One image looked up by name (see Artwork), or the placeholder that takes
 * its place in the same frame when the file is not there yet: a cream card
 * with kraft stripes and a handwritten label saying what belongs there.
 */
class ArtImage
{
    public function __construct(
        public readonly string $kind,
        public readonly string $name,
        public readonly string $label,
        public readonly string $alt,
        private readonly ?string $version,
    ) {}

    public function exists(): bool
    {
        return $this->version !== null;
    }

    /**
     * The image resized to the given width (one of races.art_widths), or null for the placeholder.
     */
    public function url(int $width): ?string
    {
        if ($this->version === null) {
            return null;
        }

        return route('art.show', ['kind' => $this->kind, 'width' => $width, 'name' => $this->name]).'?v='.$this->version;
    }

    /**
     * Where the figure sits in the image, when measured (oof:figure-boxes).
     */
    public function figureBox(): ?FigureBox
    {
        return $this->exists() ? app(FigureBoxes::class)->for($this) : null;
    }

    /**
     * The path below the art folder, as shown in the report of missing art.
     */
    public function relativePath(): string
    {
        return Artwork::folder($this->kind)."/{$this->name}.png";
    }
}
