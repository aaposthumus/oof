<?php

namespace App\Support\Races;

use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Facades\File;

/**
 * The figure boxes of the driver images (FigureBounds), measured once by
 * oof:figure-boxes into one JSON file (config races.figure_boxes_path),
 * which is committed: production only reads it, like the stamp masks.
 * Each entry is keyed by the image's path below the art folder and keeps
 * the file's SHA-1 and size: a box whose file has since changed size is
 * not used, and the command's --check compares the SHA-1.
 */
#[Singleton]
class FigureBoxes
{
    /**
     * @var array<string, array{sha1: string, bytes: int, width: int, height: int, box: array{0: int, 1: int, 2: int, 3: int}}>|null
     */
    private ?array $entries = null;

    /**
     * The figure's box in the image, or null when it has not been measured
     * from this file (missing, or the file changed since).
     */
    public function for(ArtImage $image): ?FigureBox
    {
        $entry = $this->all()[$image->relativePath()] ?? null;
        $source = Artwork::sourcePath($image->kind, $image->name);

        if ($entry === null || ! is_file($source) || filesize($source) !== $entry['bytes']) {
            return null;
        }

        return new FigureBox(...$entry['box'], imageWidth: $entry['width'], imageHeight: $entry['height']);
    }

    /**
     * @return array<string, array{sha1: string, bytes: int, width: int, height: int, box: array{0: int, 1: int, 2: int, 3: int}}>
     */
    public function all(): array
    {
        if ($this->entries === null) {
            $path = self::path();
            $this->entries = is_file($path) ? (array) json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : [];
        }

        return $this->entries;
    }

    /**
     * @param  array<string, array{sha1: string, bytes: int, width: int, height: int, box: array{0: int, 1: int, 2: int, 3: int}}>  $entries
     */
    public function save(array $entries): void
    {
        ksort($entries);
        File::ensureDirectoryExists(dirname(self::path()));
        File::put(self::path(), json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
        $this->entries = $entries;
    }

    public static function path(): string
    {
        return (string) config('races.figure_boxes_path');
    }
}
