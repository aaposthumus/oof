<?php

namespace App\Support\Cast;

use App\Models\DriverStanding;
use App\Models\Season;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The racer shown large on the Cast page before anyone hovers: during the
 * reveal days (while a driver on the grid is still to be revealed) the most
 * recently revealed driver; then the reigning champion (last season's
 * Formula 1 world champion) until round 1; then the OOFscore leader. Falls
 * back to the first driver of the roster.
 */
class PreSelectedRacer
{
    /**
     * @param  Collection<int, LineupEntry>  $grid
     */
    public static function pick(Collection $grid, Season $season, SeasonStandings $standings, CarbonInterface $now): ?LineupEntry
    {
        if ($grid->isEmpty()) {
            return null;
        }

        $byDriver = $grid->keyBy(fn (LineupEntry $entry): int => $entry->driver->id);

        if ($grid->contains(fn (LineupEntry $entry): bool => ! $entry->driver->isRevealed($now))) {
            return $grid
                ->filter(fn (LineupEntry $entry): bool => $entry->driver->revealsAt() !== null && $entry->driver->isRevealed($now))
                ->sortByDesc(fn (LineupEntry $entry): int => $entry->driver->revealsAt()->getTimestamp())
                ->first()
                ?? $grid->first(fn (LineupEntry $entry): bool => $entry->driver->isRevealed($now))
                ?? $grid->first();
        }

        if (! $standings->hasStarted()) {
            $champion = self::reigningChampion($season);

            return ($champion === null ? null : $byDriver->get($champion)) ?? $grid->first();
        }

        $leader = $standings->order()->first(fn (int $driverId): bool => $byDriver->has($driverId));

        return ($leader === null ? null : $byDriver->get($leader)) ?? $grid->first();
    }

    /**
     * Last season's world champion: P1 in the drivers' standings after its final round.
     */
    public static function reigningChampion(Season $season): ?int
    {
        return DriverStanding::query()
            ->join('rounds', 'rounds.id', '=', 'driver_standings.round_id')
            ->join('seasons', 'seasons.id', '=', 'rounds.season_id')
            ->where('seasons.year', $season->year - 1)
            ->where('driver_standings.position', 1)
            ->orderByDesc('rounds.round_number')
            ->value('driver_standings.driver_id');
    }
}
