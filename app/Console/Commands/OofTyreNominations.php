<?php

namespace App\Console\Commands;

use App\Models\Round;
use App\Support\PreRace\FiaTyreNominationReader;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use RuntimeException;

class OofTyreNominations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'oof:tyre-nominations
        {--season= : Every round of this season up to this race week that has no nomination}
        {--round= : With --season: only this round, read again even if it has a nomination (a manual one is kept)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Read Pirelli\'s tyre nominations (C-numbers) from the FIA\'s Pirelli preview for this race week\'s rounds that have none yet';

    /**
     * Execute the console command.
     */
    public function handle(FiaTyreNominationReader $reader): int
    {
        if ($this->option('round') !== null && $this->option('season') === null) {
            $this->components->error('--round needs --season.');

            return self::FAILURE;
        }

        $rounds = $this->rounds();

        if ($rounds->isEmpty()) {
            $this->components->info('No round without a tyre nomination in this race week.');

            return self::SUCCESS;
        }

        $failed = false;

        foreach ($rounds as $round) {
            $label = "{$round->season->year} R{$round->round_number} {$round->name}";

            try {
                $result = $reader->read($round);
            } catch (RequestException|ConnectionException|RuntimeException $exception) {
                $this->components->error("{$label}: {$exception->getMessage()}");
                $failed = true;

                continue;
            }

            $compounds = $result['compounds'] === null ? '' : " C{$result['compounds']['hard']}/C{$result['compounds']['medium']}/C{$result['compounds']['soft']}";

            match ($result['status']) {
                'stored' => $this->components->info("{$label}:{$compounds} (hard/medium/soft) from {$result['url']}"),
                'kept' => $this->components->info("{$label}: the FIA says{$compounds}; the nomination entered by hand is kept."),
                'not_found' => $this->components->warn("{$label}: no Pirelli preview published yet."),
                'unreadable' => $this->components->warn("{$label}: no compound table found in {$result['url']}; enter it by hand."),
            };
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return Collection<int, Round>
     */
    private function rounds(): Collection
    {
        $lastRaceDay = today()->addDays(config('fia.race_week_days'));

        return Round::query()
            ->with('season')
            ->when($this->option('season') !== null,
                fn (Builder $query) => $query
                    ->whereHas('season', fn (Builder $query) => $query->where('year', (int) $this->option('season')))
                    ->when($this->option('round') !== null,
                        fn (Builder $query) => $query->where('round_number', (int) $this->option('round')),
                        fn (Builder $query) => $query->whereDate('date', '<=', $lastRaceDay)->whereDoesntHave('tyreNomination')),
                fn (Builder $query) => $query
                    ->whereDate('date', '>=', today())
                    ->whereDate('date', '<=', $lastRaceDay)
                    ->whereDoesntHave('tyreNomination'))
            ->orderBy('date')
            ->get();
    }
}
