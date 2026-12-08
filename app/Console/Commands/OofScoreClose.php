<?php

namespace App\Console\Commands;

use App\Achievements\OofScoreStandings;
use App\Achievements\SeasonNotClosable;
use App\Enums\SessionType;
use App\Models\PitStop;
use App\Models\Round;
use App\Models\Season;
use App\OpenF1\LateStopTimes;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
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
     * The pit visits OpenF1 timed per Grand Prix (Table for One reads its
     * stop times), and the Grands Prix without Jolpica pit stops, which Slow
     * Food names in its detail and Fine Dining cannot judge.
     */
    private function showTiming(Season $season, LateStopTimes $stopTimes): void
    {
        $coverage = $stopTimes->grandPrixCoverage($season);
        $withoutPitStops = $coverage->pluck('round')->reject(fn (Round $round) => PitStop::query()
            ->whereHas('driverEntry.raceSession', fn (Builder $session) => $session->where('round_id', $round->id)->where('type', SessionType::Race))
            ->exists());

        $this->table(['Round', 'Grand Prix', 'Pit visits', 'Timed', 'Share'], $coverage->map(fn (array $row) => [
            $row['round']->round_number,
            $row['round']->name,
            $row['visits'],
            $row['timed'],
            $row['visits'] === 0 ? '-' : round(100 * $row['timed'] / $row['visits']).'%',
        ])->all());

        if ($withoutPitStops->isNotEmpty()) {
            $this->components->warn("{$withoutPitStops->count()} of {$coverage->count()} Grands Prix have no Jolpica pit stops, so Slow Food names them as without pit data: {$withoutPitStops->pluck('name')->implode(', ')}.");
        }
    }
}
