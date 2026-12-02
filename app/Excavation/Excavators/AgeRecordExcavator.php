<?php

namespace App\Excavation\Excavators;

use App\Enums\SessionType;
use App\Excavation\Candidate;
use App\Excavation\DigParameters;
use App\Excavation\Excavator;
use App\Excavation\Support\CareerTimeline;
use App\Models\QualifyingResult;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The youngest and oldest winners, pole sitters and podium finishers: each
 * driver once, youngest at their first and oldest at their last. Pole is
 * qualifying position 1 where qualifying data exists, otherwise grid 1, but
 * never on a shared car, whose grid both drivers get. Records set in the
 * same race by one driver become one candidate.
 *
 * Next to today's ranking it records whether that race set the record at
 * the time: younger (or older) than everyone in every earlier race, and
 * until which season it stood. The first race ever sets no record (there
 * was nothing to beat). Such a record scores record_at_the_time_bonus
 * extra, and is a candidate even outside today's top.
 */
class AgeRecordExcavator implements Excavator
{
    private const LABELS = ['win' => 'winner', 'pole' => 'pole sitter', 'podium' => 'podium finisher'];

    public function __construct(private CareerTimeline $timeline) {}

    public function key(): string
    {
        return 'age_record';
    }

    public function version(): int
    {
        return 2;
    }

    public function dig(DigParameters $parameters): Collection
    {
        $top = (int) config('excavators.age_record.top');
        $rows = $this->timeline->rows()
            ->filter(fn (object $row) => $row->date_of_birth !== null)
            ->each(fn (object $row) => $row->age_days ??= (int) CarbonImmutable::parse($row->date_of_birth)->diffInDays(CarbonImmutable::parse($row->date)));

        $categories = [
            'win' => $rows->where('is_win', true),
            'pole' => $this->poles($rows),
            'podium' => $rows->where('is_podium', true),
        ];

        $records = collect();
        $bonus = (float) config('excavators.age_record.record_at_the_time_bonus');

        foreach ($categories as $category => $hits) {
            foreach (['youngest' => false, 'oldest' => true] as $direction => $descending) {
                $kind = "{$direction} ".self::LABELS[$category];
                $atTheTime = $this->recordsAtTheTime($hits, $descending);

                $hits->groupBy('driver_id')
                    ->map(fn (Collection $driverHits) => $descending ? $driverHits->sortByDesc('age_days')->first() : $driverHits->sortBy('age_days')->first())
                    ->sortBy('age_days', descending: $descending)
                    ->values()
                    ->each(function (object $row, int $index) use ($records, $atTheTime, $kind, $top, $bonus) {
                        $inTop = $index < $top;
                        $key = $row->round_id.':'.$row->driver_id;
                        $until = array_key_exists($key, $atTheTime) ? $atTheTime[$key] : false;

                        if (! $inTop && $until === false) {
                            return;
                        }

                        $records->push([
                            'row' => $row,
                            'rank' => $index + 1,
                            'kind' => $kind,
                            'record' => $inTop ? "{$kind} #".($index + 1) : null,
                            'at_the_time' => $until === false ? null : "{$kind} ever at the time, ".match (true) {
                                $until === null => 'still the record',
                                $until === $row->year => 'a record until later that season',
                                default => "a record until {$until}",
                            },
                            'score' => round(($inTop ? 100 * ($top - $index) / $top : 0) + ($until === false ? 0 : $bonus), 2),
                        ]);
                    });
            }
        }

        return $records
            ->filter(fn (array $record) => $parameters->includes($record['row']->year))
            ->groupBy(fn (array $record) => $record['row']->round_id.':'.$record['row']->driver_id)
            ->map(function (Collection $driverRecords) {
                $row = $driverRecords->first()['row'];
                $byRank = $driverRecords->sortBy('rank');
                $best = $byRank->first();

                return new Candidate(
                    roundId: $row->round_id,
                    driverId: $row->driver_id,
                    seasonTeamId: $row->season_team_id,
                    score: (float) $driverRecords->max('score'),
                    evidence: [
                        'records' => $byRank->pluck('record')->filter()->implode(', '),
                        'record_at_the_time' => $byRank->pluck('at_the_time')->filter()->implode('; ') ?: null,
                        'age_days' => $row->age_days,
                        'age_years' => (int) CarbonImmutable::parse($row->date_of_birth)->diffInYears(CarbonImmutable::parse($row->date)),
                        'best_record' => $best['kind'],
                        'best_rank' => $best['rank'],
                        'all_time_record' => $best['rank'] === 1,
                    ],
                );
            })
            ->values();
    }

    /**
     * The hits that set the record at the time: younger (or older, when
     * $oldest) than every hit in every earlier race, and the most extreme of
     * their own race. Keyed round_id:driver_id, each with the season in which
     * the next record broke it, or null while it still stands.
     *
     * @param  Collection<int, object>  $hits
     * @return array<string, int|null>
     */
    private function recordsAtTheTime(Collection $hits, bool $oldest): array
    {
        $beats = fn (int $age, int $record): bool => $oldest ? $age > $record : $age < $record;
        $holders = [];
        $current = [];
        $record = null;

        foreach ($hits->sortBy([['date', 'asc'], ['round_number', 'asc']])->groupBy('round_id') as $race) {
            $raceBest = $oldest ? $race->max('age_days') : $race->min('age_days');

            if ($record !== null && $beats($raceBest, $record)) {
                foreach ($current as $key) {
                    $holders[$key] = $race->first()->year;
                }

                $current = $race->where('age_days', $raceBest)->map(fn (object $row) => $row->round_id.':'.$row->driver_id)->unique()->values()->all();

                foreach ($current as $key) {
                    $holders[$key] = null;
                }
            }

            if ($record === null || $beats($raceBest, $record)) {
                $record = $raceBest;
            }
        }

        return $holders;
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return Collection<int, object>
     */
    private function poles(Collection $rows): Collection
    {
        $qualifyingPoles = QualifyingResult::query()
            ->toBase()
            ->join('driver_entries', 'driver_entries.id', '=', 'qualifying_results.driver_entry_id')
            ->join('race_sessions', 'race_sessions.id', '=', 'driver_entries.race_session_id')
            ->where('race_sessions.type', SessionType::Qualifying)
            ->where('qualifying_results.position', 1)
            ->get(['race_sessions.round_id', 'driver_entries.driver_id'])
            ->mapWithKeys(fn (object $pole) => [(int) $pole->round_id => (int) $pole->driver_id]);

        return $rows->filter(fn (object $row) => $qualifyingPoles->has($row->round_id)
            ? $qualifyingPoles[$row->round_id] === $row->driver_id
            : $row->grid === 1 && ! $row->is_shared_car)
            ->unique(fn (object $row) => $row->round_id.':'.$row->driver_id);
    }
}
