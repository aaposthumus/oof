<?php

namespace App\Support\Races;

use App\Enums\AchievementTier;
use App\Models\Achievement;
use Illuminate\Support\Collection;

/**
 * One stamp type within a session group of the race page: its earnings, the
 * people who earned it (with how often) and whether it shows as a lock.
 */
class StampTile
{
    public const int HEADSHOTS_SHOWN = 3;

    /**
     * @param  Collection<int, StampEarning>  $earnings
     */
    public function __construct(
        public readonly Achievement $achievement,
        public readonly Collection $earnings,
        public readonly bool $locked,
    ) {}

    public function count(): int
    {
        return $this->earnings->count();
    }

    public function tier(): ?AchievementTier
    {
        return $this->earnings->first()?->award->tier ?? $this->achievement->tier;
    }

    /**
     * Each earner once, in order of their first earning, with how often they earned it.
     *
     * @return Collection<int, array{earner: Earner, times: int}>
     */
    public function earners(): Collection
    {
        return $this->earnings
            ->groupBy(fn (StampEarning $earning): string => $earning->earner->key)
            ->map(fn (Collection $earnings): array => ['earner' => $earnings->first()->earner, 'times' => $earnings->count()])
            ->values();
    }

    /**
     * @return Collection<int, array{earner: Earner, times: int}>
     */
    public function shownEarners(): Collection
    {
        return $this->earners()->take(self::HEADSHOTS_SHOWN);
    }

    public function hiddenEarnerCount(): int
    {
        return max(0, $this->earners()->count() - self::HEADSHOTS_SHOWN);
    }
}
