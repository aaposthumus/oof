<?php

namespace App\Console\Commands;

use App\Support\PreRace\PirelliSuggestionReader;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use RuntimeException;

class OofPirelliSuggestions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'oof:pirelli-suggestions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Read the tyre nominations in Pirelli\'s new F1 press releases as suggestions to confirm in the admin (Tyre nominations)';

    /**
     * Execute the console command.
     */
    public function handle(PirelliSuggestionReader $reader): int
    {
        try {
            $report = $reader->run();
        } catch (RequestException|ConnectionException|RuntimeException $exception) {
            $this->components->error("Pirelli's news feed could not be read: {$exception->getMessage()}");

            return self::FAILURE;
        }

        $this->components->info("Pirelli: {$report['read']} F1 releases read, {$report['unchanged']} unchanged since last time.");

        foreach ($report['suggestions'] as $suggestion) {
            $this->components->twoColumnDetail('Suggestion', $suggestion);
        }

        foreach ($report['skipped'] as $skipped) {
            $this->components->warn("Skipped, enter by hand if it is a nomination: {$skipped}");
        }

        return self::SUCCESS;
    }
}
