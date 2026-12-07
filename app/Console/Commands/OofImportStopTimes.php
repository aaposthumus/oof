<?php

namespace App\Console\Commands;

use App\Models\RaceSession;
use App\Models\Season;
use App\OpenF1\LateStopTimes;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

class OofImportStopTimes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'oof:import:stop-times
        {--weeks=8 : Race and sprint sessions that ended this many weeks ago or less}
        {--season= : Instead, every race and sprint session of this season}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch the OpenF1 pit data of recent race and sprint sessions that are not fully timed again, for stop times OpenF1 fills in late, and normalize it (the hourly achievements run re-decides what changed)';

    /**
     * Execute the console command.
     */
    public function handle(LateStopTimes $stopTimes): int
    {
        if ($this->option('season') !== null) {
            $season = Season::query()->where('year', (int) $this->option('season'))->first();

            if ($season === null) {
                $this->components->error("There is no season {$this->option('season')}.");

                return self::FAILURE;
            }

            $sessions = $stopTimes->seasonSessions($season);
            $scope = "season {$season->year}";
        } else {
            $weeks = (int) $this->option('weeks');
            $sessions = $stopTimes->recentSessions($weeks);
            $scope = "the last {$weeks} weeks";
        }

        try {
            $report = $stopTimes->refresh($sessions);
        } catch (RequestException|ConnectionException $exception) {
            $this->components->error('['.now()->toDateTimeString()."] Late stop times stopped: {$exception->getMessage()}");

            return self::FAILURE;
        }

        self::writeReport($this, $report, $scope);

        return self::SUCCESS;
    }

    /**
     * One line per session fetched again, then the totals, for the log.
     *
     * @param  array{checked: int, fully_timed: int, closed: int, refetched: list<array{session: RaceSession, visits: int, timed_before: int, timed_after: int}>}  $report
     */
    public static function writeReport(Command $command, array $report, string $scope): void
    {
        foreach ($report['refetched'] as $row) {
            $session = $row['session'];
            $command->line("  {$session->round->season->year} R{$session->round->round_number} {$session->round->name} {$session->type->value}: {$row['timed_after']} of {$row['visits']} visits timed (was {$row['timed_before']})");
        }

        $added = collect($report['refetched'])->sum(fn (array $row) => $row['timed_after'] - $row['timed_before']);
        $refetched = count($report['refetched']);

        $command->getOutput()->writeln('  ['.now()->toDateTimeString()."] Late stop times, {$scope}: {$report['checked']} race and sprint sessions checked, {$report['fully_timed']} fully timed, {$report['closed']} in closed seasons, {$refetched} fetched again; {$added} stop times added.");
    }
}
