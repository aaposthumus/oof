<?php

namespace App\Support\Cast;

use App\Enums\AchievementShelf;
use App\Support\Races\StampOfTheWeekend;
use Illuminate\Support\Collection;

/**
 * A driver's trophy cabinet for a season: the glory shelf (only once he has
 * a glory stamp) above the OOF cabinet, then the Oofies, the season awards
 * (only once he has one), each with its own count. One stand per stamp type
 * with its count. Sorted chronologically, oldest first (the default), or
 * by tier. The page lays the stands out on shelves of a fixed size (config
 * cast.stands_per_shelf), adding a shelf when the last one is full.
 */
class TrophyCabinet
{
    public const string SORT_EARNED = 'earned';

    public const string SORT_TIER = 'tier';

    /**
     * Section headings, in the order of the cabinet.
     */
    public const array TITLES = ['glory' => 'Glory shelf', 'oof' => 'OOF cabinet', 'oofies' => 'The Oofies'];

    /**
     * @param  Collection<int, DriverStamp>  $glory
     * @param  Collection<int, DriverStamp>  $oof
     * @param  Collection<int, DriverStamp>  $oofies
     */
    public function __construct(
        public readonly Collection $glory,
        public readonly Collection $oof,
        public readonly Collection $oofies,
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

        $sections = $sorted->values()->groupBy(fn (DriverStamp $stamp): string => self::sectionOf($stamp));

        return new self(
            $sections->get('glory', collect())->values(),
            $sections->get('oof', collect())->values(),
            $sections->get('oofies', collect())->values(),
            $sort === self::SORT_TIER ? self::SORT_TIER : self::SORT_EARNED,
        );
    }

    /**
     * The sections in the order of the cabinet, keyed as TITLES.
     *
     * @return array<string, Collection<int, DriverStamp>>
     */
    public function sections(): array
    {
        return ['glory' => $this->glory, 'oof' => $this->oof, 'oofies' => $this->oofies];
    }

    public function isEmpty(): bool
    {
        return $this->glory->isEmpty() && $this->oof->isEmpty() && $this->oofies->isEmpty();
    }

    public function gloryCount(): int
    {
        return self::count($this->glory);
    }

    public function oofCount(): int
    {
        return self::count($this->oof);
    }

    public function oofiesCount(): int
    {
        return self::count($this->oofies);
    }

    /**
     * Every award on the stands, each stand counting its ×N.
     *
     * @param  Collection<int, DriverStamp>  $stands
     */
    public static function count(Collection $stands): int
    {
        return $stands->sum(fn (DriverStamp $stamp): int => $stamp->count());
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

    /**
     * The Oofies have their own section, whatever their side; anything
     * else not on the glory shelf goes in the OOF cabinet.
     */
    private static function sectionOf(DriverStamp $stamp): string
    {
        return match ($stamp->achievement->shelf) {
            AchievementShelf::Glory => 'glory',
            AchievementShelf::Oofies => 'oofies',
            default => 'oof',
        };
    }
}
