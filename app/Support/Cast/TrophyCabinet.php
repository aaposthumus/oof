<?php

namespace App\Support\Cast;

use App\Enums\AchievementShelf;
use App\Enums\AchievementSide;
use App\Support\Races\StampOfTheWeekend;
use Illuminate\Support\Collection;

/**
 * A driver's trophy cabinet for a season: the glory shelf (only once he has
 * a glory stamp) above the OOF cabinet, one stand per stamp type with its
 * count. Sorted chronologically, oldest first (the default), or by tier.
 * The page lays the stands out on shelves of a fixed size (config
 * cast.stands_per_shelf), adding a shelf when the last one is full.
 */
class TrophyCabinet
{
    public const string SORT_EARNED = 'earned';

    public const string SORT_TIER = 'tier';

    /**
     * @param  Collection<int, DriverStamp>  $glory
     * @param  Collection<int, DriverStamp>  $oof
     */
    public function __construct(
        public readonly Collection $glory,
        public readonly Collection $oof,
        public readonly string $sort,
    ) {}

    /**
     * @param  Collection<int, DriverStamp>  $stamps
     */
    public static function of(Collection $stamps, string $sort): self
    {
        $sorted = $sort === self::SORT_TIER
            ? $stamps->sortBy([
                fn (DriverStamp $a, DriverStamp $b): int => StampOfTheWeekend::tierRank($b->awards->first()->tier) <=> StampOfTheWeekend::tierRank($a->awards->first()->tier),
                fn (DriverStamp $a, DriverStamp $b): int => $a->firstEarnedAt() <=> $b->firstEarnedAt(),
            ])
            : $stamps->sortBy(fn (DriverStamp $stamp): string => $stamp->firstEarnedAt());

        [$glory, $oof] = $sorted->values()->partition(fn (DriverStamp $stamp): bool => self::isGlory($stamp));

        return new self($glory->values(), $oof->values(), $sort === self::SORT_TIER ? self::SORT_TIER : self::SORT_EARNED);
    }

    public function isEmpty(): bool
    {
        return $this->glory->isEmpty() && $this->oof->isEmpty();
    }

    public function gloryCount(): int
    {
        return $this->glory->sum(fn (DriverStamp $stamp): int => $stamp->count());
    }

    public function oofCount(): int
    {
        return $this->oof->sum(fn (DriverStamp $stamp): int => $stamp->count());
    }

    /**
     * Stands per shelf: full shelves, the last one with what is left.
     *
     * @param  Collection<int, DriverStamp>  $stands
     * @return Collection<int, Collection<int, DriverStamp>>
     */
    public static function shelves(Collection $stands, int $perShelf): Collection
    {
        return $stands->chunk($perShelf)->map(fn (Collection $shelf): Collection => $shelf->values())->values();
    }

    private static function isGlory(DriverStamp $stamp): bool
    {
        $achievement = $stamp->achievement;

        return $achievement->shelf === AchievementShelf::Glory
            || ($achievement->shelf === AchievementShelf::Oofies && $achievement->side === AchievementSide::Glory);
    }
}
