<?php

namespace App\Support\Cast;

use Illuminate\Support\Collection;

/**
 * The three driver cards under a driver page: his teammate, and the
 * drivers directly above and below him in the OOFscore standings. The
 * leader gets the two below, the last driver the two above; a teammate who
 * is also a neighbour is skipped for the next driver in that direction.
 * Before round 1: the teammate plus the drivers before and after him in
 * roster order. A reserve gets his team's regular drivers first.
 */
class AroundDriver
{
    public const int CARDS = 3;

    /**
     * @return Collection<int, array{entry: LineupEntry, relation: string, position: int|null}>
     *                                                                                          relation: teammate, ahead, behind or grid
     */
    public static function for(LineupEntry $entry, SeasonLineup $lineup, SeasonStandings $standings): Collection
    {
        $teammates = $lineup->teammates($entry)->take($entry->isReserve ? 2 : 1);
        $cards = $teammates->map(fn (LineupEntry $teammate): array => self::card($teammate, 'teammate', $standings));
        $taken = $teammates->map(fn (LineupEntry $teammate): int => $teammate->driver->id)->push($entry->driver->id);
        $wanted = self::CARDS - $cards->count();

        $order = $standings->hasStarted() && $standings->position($entry->driver->id) !== null
            ? $standings->order()->filter(fn (int $driverId): bool => $lineup->find($driverId) !== null)->values()
            : $lineup->grid()->map(fn (LineupEntry $candidate): int => $candidate->driver->id)->values();

        if (! $order->contains($entry->driver->id)) {
            $order = $lineup->entries->map(fn (LineupEntry $candidate): int => $candidate->driver->id)->values();
        }

        $index = $order->search($entry->driver->id);
        $above = $order->slice(0, $index)->reverse()->reject(fn (int $id): bool => $taken->contains($id))->values();
        $below = $order->slice($index + 1)->reject(fn (int $id): bool => $taken->contains($id))->values();

        $picked = match (true) {
            $above->isEmpty() => $below->take($wanted)->map(fn (int $id): array => [$id, 'behind']),
            $below->isEmpty() => $above->take($wanted)->reverse()->map(fn (int $id): array => [$id, 'ahead']),
            default => collect([[$above->first(), 'ahead'], [$below->first(), 'behind']])
                ->concat($above->slice(1)->map(fn (int $id): array => [$id, 'ahead']))
                ->take($wanted),
        };

        $relation = fn (string $direction): string => $standings->hasStarted() ? $direction : 'grid';

        return $cards
            ->concat($picked->values()->map(fn (array $pick): array => self::card($lineup->find($pick[0]), $relation($pick[1]), $standings)))
            ->values();
    }

    /**
     * @return array{entry: LineupEntry, relation: string, position: int|null}
     */
    private static function card(LineupEntry $entry, string $relation, SeasonStandings $standings): array
    {
        return ['entry' => $entry, 'relation' => $relation, 'position' => $standings->position($entry->driver->id)];
    }
}
