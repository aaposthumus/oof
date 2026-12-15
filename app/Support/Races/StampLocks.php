<?php

namespace App\Support\Races;

use App\Models\AchievementAward;

/**
 * The lock rule: every season starts locked, and a stamp unlocks the first
 * time it is earned in the current season. On the archive pages a stamp not
 * yet unlocked shows as a lock in its tier colour (no name, no art); once
 * unlocked, its archive tiles open everywhere. The public stamp art is only
 * served for unlocked stamps.
 */
class StampLocks
{
    /**
     * @var array<int, true>|null
     */
    private ?array $unlocked = null;

    public function isUnlocked(int $achievementId): bool
    {
        $this->unlocked ??= AchievementAward::query()
            ->publishable()
            ->whereHas('season', fn ($season) => $season->where('year', RaceCalendar::currentYear()))
            ->distinct()
            ->pluck('achievement_id')
            ->mapWithKeys(fn (int $id): array => [$id => true])
            ->all();

        return isset($this->unlocked[$achievementId]);
    }

    /**
     * Whether the stamp shows as a lock on a page of this season.
     */
    public function isLocked(int $achievementId, int $year): bool
    {
        return RaceCalendar::isArchive($year) && ! $this->isUnlocked($achievementId);
    }
}
