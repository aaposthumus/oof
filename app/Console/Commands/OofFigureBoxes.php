<?php

namespace App\Console\Commands;

use App\Support\Races\Artwork;
use App\Support\Races\FigureBounds;
use App\Support\Races\FigureBoxes;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Finder\SplFileInfo;

class OofFigureBoxes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'oof:figure-boxes
        {--check : Only check that every driver image has a box measured from its current file and sits in a season folder; writes nothing}
        {--all : Measure every image again, also those whose file has not changed}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Measure the box around the figure in every driver image (characters/drivers/<season>, all poses) into the committed figure-boxes file, which is also the index of the season folders, so the cast plates show every figure at the same width on one baseline; the images are only read';

    /**
     * Execute the console command.
     */
    public function handle(FigureBoxes $boxes): int
    {
        $artPath = rtrim((string) config('races.art_path'), '/');
        $folder = Artwork::folder('drivers');

        if (! is_dir("{$artPath}/{$folder}")) {
            $this->components->error("No driver images in {$artPath}/{$folder}.");

            return self::FAILURE;
        }

        $files = $this->seasonImages("{$artPath}/{$folder}")
            ->mapWithKeys(fn (SplFileInfo $file): array => ["{$folder}/".basename($file->getPath())."/{$file->getFilename()}" => $file->getPathname()]);
        $outside = $this->images("{$artPath}/{$folder}")->map(fn (SplFileInfo $file): string => "{$folder}/{$file->getFilename()}");
        $entries = $boxes->all();
        $stale = $files->filter(fn (string $path, string $key): bool => $this->option('all') || ($entries[$key]['sha1'] ?? null) !== sha1_file($path));
        $gone = array_diff_key($entries, $files->all());

        if ($this->option('check')) {
            return $this->report($files->count(), $stale->keys(), array_keys($gone), $outside);
        }

        foreach ($outside as $key) {
            $this->components->twoColumnDetail($key, '<fg=yellow>outside a season folder: not measured</>');
        }

        foreach ($stale as $key => $path) {
            $entries[$key] = $this->measure($path);
            $this->components->twoColumnDetail($key, implode(' ', $entries[$key]['box']));
        }

        $boxes->save(array_diff_key($entries, $gone));
        $this->components->info("{$stale->count()} of {$files->count()} images measured, ".count($gone).' gone; saved to '.FigureBoxes::path().'.');

        return self::SUCCESS;
    }

    /**
     * The images in the season folders (named by a year) of the directory.
     *
     * @return Collection<int, SplFileInfo>
     */
    private function seasonImages(string $directory): Collection
    {
        return collect(File::directories($directory))
            ->filter(fn (string $folder): bool => preg_match('/^\d{4}$/', basename($folder)) === 1)
            ->sort()
            ->flatMap(fn (string $folder): Collection => $this->images($folder))
            ->values();
    }

    /**
     * The images directly in the directory.
     *
     * @return Collection<int, SplFileInfo>
     */
    private function images(string $directory): Collection
    {
        return collect(File::files($directory))
            ->filter(fn (SplFileInfo $file): bool => strtolower($file->getExtension()) === 'png')
            ->sortBy(fn (SplFileInfo $file): string => $file->getFilename())
            ->values();
    }

    /**
     * @return array{sha1: string, bytes: int, width: int, height: int, box: array{0: int, 1: int, 2: int, 3: int}}
     */
    private function measure(string $path): array
    {
        $image = @imagecreatefrompng($path);

        if ($image === false) {
            throw new RuntimeException("Cannot read the image {$path}.");
        }

        $box = FigureBounds::of($image) ?? ['left' => 0, 'top' => 0, 'right' => imagesx($image) - 1, 'bottom' => imagesy($image) - 1];

        return [
            'sha1' => (string) sha1_file($path),
            'bytes' => (int) filesize($path),
            'width' => imagesx($image),
            'height' => imagesy($image),
            'box' => [$box['left'], $box['top'], $box['right'], $box['bottom']],
        ];
    }

    /**
     * @param  Collection<int, string>  $stale
     * @param  list<string>  $gone
     * @param  Collection<int, string>  $outside
     */
    private function report(int $count, Collection $stale, array $gone, Collection $outside): int
    {
        foreach ($outside as $key) {
            $this->components->twoColumnDetail($key, '<fg=red>outside a season folder</>');
        }

        foreach ($stale as $key) {
            $this->components->twoColumnDetail($key, '<fg=yellow>not measured from this file</>');
        }

        foreach ($gone as $key) {
            $this->components->twoColumnDetail($key, '<fg=yellow>measured, but the image is gone</>');
        }

        if ($outside->isNotEmpty()) {
            $this->components->error("{$outside->count()} driver images sit directly in ".Artwork::folder('drivers').': move each into the folder of the first season it applies to (<season>/).');
        }

        if ($stale->isEmpty() && $gone === []) {
            if ($outside->isNotEmpty()) {
                return self::FAILURE;
            }

            $this->components->info("All {$count} driver images have a current figure box.");

            return self::SUCCESS;
        }

        $this->components->error("{$stale->count()} of {$count} images have no current figure box: run php artisan oof:figure-boxes where the art is, and commit ".FigureBoxes::path().'.');

        return self::FAILURE;
    }
}
