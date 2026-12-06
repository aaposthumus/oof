<?php

namespace App\Console\Commands;

use App\Excavation\Classics\ClassicsScorer;
use Illuminate\Console\Command;

class OofClassicsScore extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'oof:classics:score';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Score every race of a past season for OOF Classics again, keeping picked and used races';

    /**
     * Execute the console command.
     */
    public function handle(ClassicsScorer $scorer): int
    {
        $scored = $scorer->rebuild();

        $this->components->info("Scored {$scored} races for OOF Classics.");

        return self::SUCCESS;
    }
}
