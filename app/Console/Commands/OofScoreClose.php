<?php

namespace App\Console\Commands;

use App\Achievements\OofScoreStandings;
use App\Achievements\SeasonNotClosable;
use App\Models\Season;
use App\OpenF1\LateStopTimes;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

class OofScoreClose extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'oof:oofscore:close
        {season : The year to close}
        {--force : Close without asking}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Close a finished season: fetch its late pit stop times and re-decide, show the timing per Grand Prix, then rebuild its OOFscore a last time and freeze its standings and points';

    /**
     * The share of pit visits a Grand Prix needs timed to count for the Food awards.
     */
    private const TIMED_ENOUGH = 0.8;

    /**
     * Execute the console command.
     */
    public function handle(OofScoreStandings $standings, LateStopTimes $stopTimes): int
    {
        $season = Season::query()->where('year', (int) $this->argument('season'))->first();

        if ($season === null) {
            $this->components->error("There is no season {$this->argument('season')}.");

            return self::FAILURE;
        }

        if ($season->oofscore_closed_at === null) {
            $this->fetchLateStopTimes($season, $stopTimes);
            $this->showTiming($season, $stopTimes);
        }

        if (! $this->option('force') && ! $this->confirm("Close {$season->year}? Its OOFscore and award points are frozen for good.")) {
            return self::FAILURE;
        }

        try {
            $standings->close($season);
        } catch (SeasonNotClosable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("{$season->year} is closed.");

        return self::SUCCESS;
    }

    /**
     * Once more before the season freezes: the pit data of its races and
     * sprints that are not fully timed, then the awards of what changed.
     */
    private function fetchLateStopTimes(Season $season, LateStopTimes $stopTimes): void
    {
        try {
            $report = $stopTimes->refresh($stopTimes->seasonSessions($season));
        } catch (RequestException|ConnectionException $exception) {
            $this->components->warn("The late stop times could not be fetched: {$exception->getMessage()}");

            return;
        }

        OofImportStopTimes::writeReport($this, $report, "season {$season->year}");

        if ($report['refetched'] !== []) {
            $this->call('oof:achievements', ['--season' => [$season->year], '--changed' => true]);
        }
    }

    /**
     * The pit visits timed per Grand Prix, as Fastest Food and Slow Food judge them.
     */
    private function showTiming(Season $season, LateStopTimes $stopTimes): void
    {
        $coverage = $stopTimes->grandPrixCoverage($season);
        $short = $coverage->filter(fn (array $row) => $row['visits'] > 0 && $row['timed'] / $row['visits'] < self::TIMED_ENOUGH);

        $this->table(['Round', 'Grand Prix', 'Pit visits', 'Timed', 'Share'], $coverage->map(fn (array $row) => [
            $row['round']->round_number,
            $row['round']->name,
            $row['visits'],
            $row['timed'],
            $row['visits'] === 0 ? '-' : round(100 * $row['timed'] / $row['visits']).'%',
        ])->all());

        if ($short->isNotEmpty()) {
            $this->components->warn("{$short->count()} of {$coverage->count()} Grands Prix have less than 80% of their pit visits timed: the Food awards leave them out.");
        }
    }
}
