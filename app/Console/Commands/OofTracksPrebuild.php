<?php

namespace App\Console\Commands;

use App\Achievements\Stamps\BackgroundRemoval;
use App\Support\Races\ArtResizer;
use App\Support\Races\Artwork;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class OofTracksPrebuild extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'oof:tracks:prebuild';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cut the background out of every track diorama and resize the copies, so no visitor waits for them; the sources are never changed';

    /**
     * Execute the console command.
     */
    public function handle(BackgroundRemoval $removal, ArtResizer $resizer): int
    {
        $folder = rtrim((string) config('races.art_path'), '/').'/'.Artwork::folder('dioramas');
        $sources = File::glob("{$folder}/*.png");

        if ($sources === []) {
            $this->components->error("No track dioramas in {$folder}.");

            return self::FAILURE;
        }

        foreach ($sources as $source) {
            $cutout = $removal->cutout($source);

            foreach (config('races.art_widths') as $width) {
                $resizer->resized($cutout, $width);
            }
        }

        $this->components->info(count($sources).' track dioramas cut out and resized.');

        return self::SUCCESS;
    }
}
