<?php

namespace App\Support\Races;

use App\Enums\AchievementTier;
use App\Enums\SessionType;
use App\Models\AchievementAward;
use App\Models\Round;
use Illuminate\Support\Collection;

/**
 * The stamp of the weekend, picked automatically from the round's awards:
 * a stamp unlocked for the first time this season wins; then the highest
 * tier; on a tie the fewest owners this season (up to and including the
 * round, so the pick never changes later); then the race over the sprint
 * over qualifying over practice.
 */
class StampOfTheWeekend
{
    /**
     * @param  Collection<int, AchievementAward>  $seasonAwards  Publishable awards of the round's season (RoundStamps::seasonAwards)
     */
    public function pick(Round $round, Collection $seasonAwards): ?AchievementAward
    {
        $roundAwards = $seasonAwards->where('round_id', $round->id);

        if ($roundAwards->isEmpty()) {
            return null;
        }

        $numberOf = fn (AchievementAward $award): int => $award->round->round_number;
        $earlier = $seasonAwards->filter(fn (AchievementAward $award): bool => $numberOf($award) < $round->round_number)->pluck('achievement_id')->flip();
        $owners = $seasonAwards
            ->filter(fn (AchievementAward $award): bool => $numberOf($award) <= $round->round_number)
            ->groupBy('achievement_id')
            ->map(fn (Collection $awards): int => $awards->map(fn (AchievementAward $award): string => self::ownerKey($award))->unique()->count());

        return $roundAwards
            ->sortBy([
                fn (AchievementAward $a, AchievementAward $b): int => $earlier->has($a->achievement_id) <=> $earlier->has($b->achievement_id),
                fn (AchievementAward $a, AchievementAward $b): int => self::tierRank($b->tier) <=> self::tierRank($a->tier),
                fn (AchievementAward $a, AchievementAward $b): int => $owners[$a->achievement_id] <=> $owners[$b->achievement_id],
                fn (AchievementAward $a, AchievementAward $b): int => self::sessionRank($b->raceSession->type) <=> self::sessionRank($a->raceSession->type),
                fn (AchievementAward $a, AchievementAward $b): int => $a->id <=> $b->id,
            ])
            ->first();
    }

    public static function tierRank(?AchievementTier $tier): int
    {
        return match ($tier) {
            AchievementTier::Platinum => 4,
            AchievementTier::Gold => 3,
            AchievementTier::Silver => 2,
            AchievementTier::Bronze => 1,
            null => 0,
        };
    }

    public static function sessionRank(SessionType $type): int
    {
        return match ($type) {
            SessionType::Race => 4,
            SessionType::Sprint => 3,
            SessionType::Qualifying, SessionType::SprintQualifying => 2,
            default => 1,
        };
    }

    private static function ownerKey(AchievementAward $award): string
    {
        return $award->recipient_type->value.':'.($award->driver_id ?? $award->team_id ?? '');
    }
}
