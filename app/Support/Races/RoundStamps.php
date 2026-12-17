<?php

namespace App\Support\Races;

use App\Enums\WeekendGroup;
use App\Models\AchievementAward;
use App\Models\Round;
use App\Models\Season;
use Illuminate\Support\Collection;

/**
 * The stamps of a round as the race page shows them: every publishable
 * award (final, not sensitive), so the page fills up as the engine marks
 * awards final, grouped by session group and then by stamp type.
 */
class RoundStamps
{
    /**
     * @param  Collection<int, AchievementAward>  $awards  The round's awards
     */
    public function __construct(
        public readonly Round $round,
        public readonly Collection $awards,
        private readonly StampLocks $locks,
    ) {}

    /**
     * Every publishable award of the season that belongs to a round, with
     * what the pages show of it.
     *
     * @return Collection<int, AchievementAward>
     */
    public static function seasonAwards(?Season $season): Collection
    {
        if ($season === null) {
            return collect();
        }

        return AchievementAward::query()
            ->publishable()
            ->where('season_id', $season->id)
            ->whereNotNull('round_id')
            ->whereNotNull('race_session_id')
            ->with(['achievement', 'raceSession', 'round.season', 'driver.nicknames', 'driverEntry', 'seasonTeam', 'team'])
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, AchievementAward>  $seasonAwards
     */
    public static function forRound(Round $round, Collection $seasonAwards, StampLocks $locks): self
    {
        return new self($round, $seasonAwards->where('round_id', $round->id)->values(), $locks);
    }

    public function count(): int
    {
        return $this->awards->count();
    }

    public function driverCount(): int
    {
        return $this->awards->whereNotNull('driver_id')->pluck('driver_id')->unique()->count();
    }

    public function countIn(WeekendGroup $group): int
    {
        return $this->awards->filter(fn (AchievementAward $award): bool => WeekendGroup::of($award->raceSession->type) === $group)->count();
    }

    public function isLocked(AchievementAward $award): bool
    {
        return $this->locks->isLocked($award->achievement_id, $this->round->season->year);
    }

    /**
     * One tile per stamp type earned in the group: highest tier first, then
     * the most earned, then by name.
     *
     * @return Collection<int, StampTile>
     */
    public function tiles(WeekendGroup $group): Collection
    {
        return $this->tilesOf($this->awards->filter(fn (AchievementAward $award): bool => WeekendGroup::of($award->raceSession->type) === $group));
    }

    /**
     * One tile per stamp type earned anywhere in the weekend, in the same order.
     *
     * @return Collection<int, StampTile>
     */
    public function weekendTiles(): Collection
    {
        return $this->tilesOf($this->awards);
    }

    /**
     * @param  Collection<int, AchievementAward>  $awards
     * @return Collection<int, StampTile>
     */
    private function tilesOf(Collection $awards): Collection
    {
        $tierRank = fn (StampTile $tile): int => StampOfTheWeekend::tierRank($tile->tier());

        return $awards
            ->groupBy('achievement_id')
            ->map(fn (Collection $awards): StampTile => new StampTile(
                $awards->first()->achievement,
                $awards->map(fn (AchievementAward $award): StampEarning => StampEarning::of($award))->values(),
                $this->isLocked($awards->first()),
            ))
            ->sortBy([
                fn (StampTile $a, StampTile $b): int => $tierRank($b) <=> $tierRank($a),
                fn (StampTile $a, StampTile $b): int => $b->count() <=> $a->count(),
                fn (StampTile $a, StampTile $b): int => $a->achievement->name <=> $b->achievement->name,
            ])
            ->values();
    }
}
