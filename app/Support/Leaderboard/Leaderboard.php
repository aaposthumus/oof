<?php

namespace App\Support\Leaderboard;

use App\Enums\AchievementShelf;
use App\Enums\LeaderboardSort;
use App\Enums\RecipientType;
use App\Models\AchievementAward;
use App\Models\Driver;
use App\Models\Round;
use App\Models\Season;
use App\Support\Cast\CastDriver;
use App\Support\Cast\LineupEntry;
use App\Support\Cast\SeasonLineup;
use App\Support\Cast\SeasonStandings;
use App\Support\Races\RaceCalendar;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * A season's OOFscore leaderboard: every driver of the season (reserves
 * and stand-ins too), after its latest round with standings.
 *
 * The position is the stored OOFscore place (equal points share it); a
 * driver without an OOFscore yet has none and comes last. Movement is
 * the places gained or lost since the previous round with standings.
 * Before round 1 every driver is on 0, alphabetical. Stamps are the
 * driver's publishable glory and OOF stamps of the season.
 */
class Leaderboard
{
    public const int PODIUM_SIZE = 3;

    /**
     * @param  Collection<int, LeaderboardRow>  $rows  In OOFscore order
     */
    private function __construct(
        public readonly int $year,
        public readonly ?Round $latestRound,
        public readonly bool $hasPreviousRound,
        public readonly Collection $rows,
    ) {}

    public static function for(int $year, ?Season $season): self
    {
        if ($season === null) {
            return new self($year, null, false, collect());
        }

        $lineup = SeasonLineup::for($season);
        $standings = SeasonStandings::for($season);
        $counts = self::stampCounts($season);
        $hasPreviousRound = $standings->previous->isNotEmpty();

        $drivers = $lineup->entries->map(fn (LineupEntry $entry): CastDriver => CastDriver::fromLineup($entry, $year));

        $missing = $standings->latest->keys()->diff($drivers->map(fn (CastDriver $cast): int => $cast->driver->id));

        if ($missing->isNotEmpty()) {
            Driver::query()->with('nicknames')->whereKey($missing->all())->get()
                ->each(fn (Driver $driver) => $drivers->push(CastDriver::of($driver, null, $driver->numberIn($year), $year)));
        }

        $rows = $drivers->map(function (CastDriver $cast) use ($standings, $counts, $hasPreviousRound): LeaderboardRow {
            $driverId = $cast->driver->id;
            $position = $standings->position($driverId);
            $previous = $standings->previousPosition($driverId);

            return new LeaderboardRow(
                $cast,
                $position,
                $position !== null && $previous !== null ? $previous - $position : null,
                $hasPreviousRound && $position !== null && $previous === null,
                $standings->points($driverId),
                $hasPreviousRound ? $standings->gained($driverId) : $standings->points($driverId),
                $counts[$driverId][AchievementShelf::Glory->value] ?? 0,
                $counts[$driverId][AchievementShelf::Oof->value] ?? 0,
            );
        });

        return new self($year, $standings->latestRound, $hasPreviousRound, self::order($rows, LeaderboardSort::OofScore));
    }

    /**
     * The leaderboard's page: /leaderboard for the current season,
     * /leaderboard/{year} for an archive season, with ?sort= unless the
     * sort is the OOFscore.
     */
    public static function url(int $year, LeaderboardSort $sort = LeaderboardSort::OofScore): string
    {
        $query = $sort === LeaderboardSort::OofScore ? [] : ['sort' => $sort->value];

        return $year === RaceCalendar::currentYear()
            ? route('leaderboard', $query)
            : route('leaderboard.season', ['year' => $year, ...$query]);
    }

    public function hasStarted(): bool
    {
        return $this->latestRound !== null;
    }

    /**
     * @return Collection<int, LeaderboardRow>
     */
    public function sorted(LeaderboardSort $sort): Collection
    {
        return self::order($this->rows, $sort);
    }

    /**
     * The first rows in OOFscore order: the top of the table.
     *
     * @return Collection<int, LeaderboardRow>
     */
    public function top(int $count): Collection
    {
        return $this->rows->take($count)->values();
    }

    /**
     * The OOFscore podium: the first three drivers with an OOFscore
     * place, none before round 1.
     *
     * @return Collection<int, LeaderboardRow>
     */
    public function podium(): Collection
    {
        return $this->rows->filter(fn (LeaderboardRow $row): bool => $row->isRanked())->take(self::PODIUM_SIZE)->values();
    }

    /**
     * Whether the biggest climber and faller show: from round 2, once
     * there is a round before the latest to compare with.
     */
    public function showsMovers(): bool
    {
        return $this->hasPreviousRound;
    }

    /**
     * The driver who gained most places since the previous round; on a
     * tie the larger OOFscore change, then alphabetical.
     */
    public function biggestClimber(): ?LeaderboardRow
    {
        return $this->mover(fn (LeaderboardRow $row): bool => $row->change > 0, -1);
    }

    /**
     * The driver who lost most places since the previous round; on a tie
     * the smallest OOFscore gain (or the largest loss), then alphabetical.
     */
    public function biggestFaller(): ?LeaderboardRow
    {
        return $this->mover(fn (LeaderboardRow $row): bool => $row->change < 0, 1);
    }

    /**
     * @param  callable(LeaderboardRow): bool  $moved
     * @param  int  $direction  -1: most places gained first, then the larger gain; 1: most places lost first, then the smaller gain
     */
    private function mover(callable $moved, int $direction): ?LeaderboardRow
    {
        if (! $this->showsMovers()) {
            return null;
        }

        return $this->rows
            ->filter(fn (LeaderboardRow $row): bool => $row->change !== null && $moved($row))
            ->sortBy([
                fn (LeaderboardRow $a, LeaderboardRow $b): int => $direction * ($a->change <=> $b->change),
                fn (LeaderboardRow $a, LeaderboardRow $b): int => $direction * ($a->gained <=> $b->gained),
                fn (LeaderboardRow $a, LeaderboardRow $b): int => self::alphabetical($a, $b),
            ])
            ->first();
    }

    /**
     * OOFscore: by place, drivers without one last. Any other sort: by its
     * column, most first, then by place. Ties go alphabetically, a driver
     * still to be revealed after the named ones.
     *
     * @param  Collection<int, LeaderboardRow>  $rows
     * @return Collection<int, LeaderboardRow>
     */
    private static function order(Collection $rows, LeaderboardSort $sort): Collection
    {
        $byPlace = fn (LeaderboardRow $a, LeaderboardRow $b): int => ($a->position ?? PHP_INT_MAX) <=> ($b->position ?? PHP_INT_MAX);

        return $rows
            ->sortBy(array_values(array_filter([
                $sort === LeaderboardSort::OofScore ? null : fn (LeaderboardRow $a, LeaderboardRow $b): int => $b->value($sort) <=> $a->value($sort),
                $byPlace,
                fn (LeaderboardRow $a, LeaderboardRow $b): int => self::alphabetical($a, $b),
            ])))
            ->values();
    }

    private static function alphabetical(LeaderboardRow $a, LeaderboardRow $b): int
    {
        return [$a->driver->hidden(), Str::lower(Str::ascii($a->driver->label()))]
            <=> [$b->driver->hidden(), Str::lower(Str::ascii($b->driver->label()))];
    }

    /**
     * Driver id => shelf => his publishable stamps of the season on the
     * glory and OOF shelves.
     *
     * @return array<int, array<string, int>>
     */
    private static function stampCounts(Season $season): array
    {
        $counts = [];

        AchievementAward::query()
            ->publishable()
            ->where('season_id', $season->id)
            ->where('recipient_type', RecipientType::Driver)
            ->whereNotNull('driver_id')
            ->whereIn('shelf', [AchievementShelf::Glory, AchievementShelf::Oof])
            ->selectRaw('driver_id, shelf, count(*) as total')
            ->groupBy('driver_id', 'shelf')
            ->toBase()
            ->get()
            ->each(function (object $row) use (&$counts): void {
                $counts[(int) $row->driver_id][$row->shelf] = (int) $row->total;
            });

        return $counts;
    }
}
