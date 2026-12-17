<?php

namespace App\Console\Commands;

use App\Enums\DriverMatchStatus;
use App\Models\UnmatchedDriver;
use App\Normalizers\NormalizationRunner;
use App\OpenF1\MatchReport;
use Illuminate\Console\Command;

class OofNormalize extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'oof:normalize
        {--season=* : Only normalize these seasons}
        {--all : Also normalize responses that were normalized before}
        {--laps : Also normalize Jolpica lap times}
        {--source= : Only normalize this source: jolpica or openf1}
        {--endpoint= : Only normalize this endpoint (e.g. session_result)}
        {--create-new-drivers : Create drivers the database does not know yet instead of listing them as needing matching (a first import only)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Translate raw Jolpica and OpenF1 responses into the core tables (safe to re-run; resumes where it stopped)';

    /**
     * Execute the console command.
     */
    public function handle(NormalizationRunner $runner, MatchReport $openF1): int
    {
        if ($this->option('create-new-drivers')) {
            config(['jolpica.create_unknown_drivers' => true]);
        }

        $runner->run(
            years: array_map('intval', $this->option('season')),
            all: (bool) $this->option('all'),
            includeLaps: (bool) $this->option('laps'),
            source: $this->option('source'),
            endpoint: $this->option('endpoint'),
            onEndpointDone: function (string $endpoint, int $normalized, int $deferred) {
                $deferredNote = $deferred > 0 ? ", <comment>{$deferred} deferred</comment>" : '';
                $this->components->twoColumnDetail($endpoint, "{$normalized} normalized{$deferredNote}");
            },
        );

        $needsMatching = UnmatchedDriver::where('status', DriverMatchStatus::NeedsMatching)->get();

        if ($needsMatching->isNotEmpty()) {
            $this->newLine();
            $this->components->warn("Drivers needing matching, whose rows were skipped (link or confirm them in the CMS): {$needsMatching->map(fn (UnmatchedDriver $driver) => "{$driver->jolpica_driver_id} (".implode(', ', $driver->seasons).')')->implode(', ')}");
        }

        if (in_array($this->option('source'), [null, 'openf1'], true)) {
            $this->newLine();
            $this->components->info('OpenF1 matching (details: php artisan oof:status)');

            foreach ($openF1->counts() as $ledger => $counts) {
                $this->components->twoColumnDetail(ucfirst($ledger), collect($counts)->map(fn (int $count, string $status) => "{$count} {$status}")->implode(', ') ?: 'none');
            }
        }

        return self::SUCCESS;
    }
}
