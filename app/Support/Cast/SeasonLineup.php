<?php

namespace App\Support\Cast;

use App\Enums\DriverRole;
use App\Models\ConstructorStanding;
use App\Models\Season;
use App\Models\SeasonDriver;
use Illuminate\Support\Collection;

/**
 * A season's drivers, each once, with the team and number of his latest
 * stint, ordered as the Cast roster shows them: teams by last season's
 * constructors' standings (the champion team first; a new team last), and
 * within a team the regular drivers by number, then the reserves.
 *
 * On the grid: reserve drivers, and race drivers still racing at the
 * season's latest round (every race driver before the season has rounds
 * filled in). Drivers who left or stood in for a few rounds are in the
 * line-up but not on the grid.
 */
class SeasonLineup
{
    /**
     * @param  Collection<int, LineupEntry>  $entries
     */
    public function __construct(
        public readonly Season $season,
        public readonly Collection $entries,
    ) {}

    /**
     * @param  bool  $upcomingNumbers  Show the numbers set in config/cast.php for the upcoming season, when this season is only the stand-in for it (the upcoming season has no data yet)
     */
    public static function for(Season $season, bool $upcomingNumbers = false): self
    {
        $setNumbers = $upcomingNumbers ? UpcomingNumbers::standingInFor($season) : [];
        $stints = SeasonDriver::query()
            ->where('season_id', $season->id)
            ->with(['driver.nicknames', 'seasonTeam'])
            ->get();

        $lastRound = $stints->max('last_round_number');
        $teamOrder = self::teamOrder($season);

        $entries = $stints
            ->groupBy('driver_id')
            ->map(function (Collection $driverStints) use ($lastRound, $setNumbers): LineupEntry {
                /** @var SeasonDriver $latest */
                $latest = $driverStints->sortByDesc(fn (SeasonDriver $stint): int => $stint->last_round_number ?? PHP_INT_MAX)->first();
                $isReserve = $latest->role === DriverRole::Reserve;
                $rounds = $driverStints->sum(fn (SeasonDriver $stint): int => $stint->first_round_number === null || $stint->last_round_number === null
                    ? 0
                    : $stint->last_round_number - $stint->first_round_number + 1);

                return new LineupEntry(
                    $latest->driver,
                    $latest->seasonTeam,
                    $setNumbers[$latest->driver->jolpica_driver_id] ?? $latest->usual_number,
                    $isReserve,
                    $isReserve || $latest->last_round_number === null || $lastRound === null || $latest->last_round_number >= $lastRound,
                    $rounds,
                );
            })
            ->sortBy([
                fn (LineupEntry $a, LineupEntry $b): int => ($teamOrder[$a->seasonTeam->team_id] ?? PHP_INT_MAX) <=> ($teamOrder[$b->seasonTeam->team_id] ?? PHP_INT_MAX),
                fn (LineupEntry $a, LineupEntry $b): int => $a->seasonTeam->name <=> $b->seasonTeam->name,
                fn (LineupEntry $a, LineupEntry $b): int => $a->isReserve <=> $b->isReserve,
                fn (LineupEntry $a, LineupEntry $b): int => ($a->number ?? PHP_INT_MAX) <=> ($b->number ?? PHP_INT_MAX),
            ])
            ->values();

        return new self($season, $entries);
    }

    /**
     * The drivers on the grid (the Cast roster), in roster order.
     *
     * @return Collection<int, LineupEntry>
     */
    public function grid(): Collection
    {
        return $this->entries->filter(fn (LineupEntry $entry): bool => $entry->onGrid)->values();
    }

    public function find(int $driverId): ?LineupEntry
    {
        return $this->entries->first(fn (LineupEntry $entry): bool => $entry->driver->id === $driverId);
    }

    /**
     * The driver's teammates: the regular drivers of his team (for a reserve
     * too), the one who raced most rounds first.
     *
     * @return Collection<int, LineupEntry>
     */
    public function teammates(LineupEntry $entry): Collection
    {
        return $this->entries
            ->filter(fn (LineupEntry $other): bool => $other->driver->id !== $entry->driver->id
                && $other->seasonTeam->id === $entry->seasonTeam->id
                && ! $other->isReserve)
            ->sortBy([
                fn (LineupEntry $a, LineupEntry $b): int => $b->onGrid <=> $a->onGrid,
                fn (LineupEntry $a, LineupEntry $b): int => $b->roundsRaced <=> $a->roundsRaced,
            ])
            ->values();
    }

    /**
     * Team id => place in last season's final constructors' standings
     * (teams carry over by team id, so Sauber's place goes to Audi).
     *
     * @return array<int, int>
     */
    private static function teamOrder(Season $season): array
    {
        $previous = Season::query()->where('year', $season->year - 1)->first();

        if ($previous === null) {
            return [];
        }

        $finalRoundId = $previous->rounds()->whereHas('constructorStandings')->orderByDesc('round_number')->value('id');

        return ConstructorStanding::query()
            ->where('round_id', $finalRoundId)
            ->with('seasonTeam')
            ->get()
            ->mapWithKeys(fn (ConstructorStanding $standing): array => [$standing->seasonTeam->team_id => (int) $standing->position])
            ->all();
    }
}
