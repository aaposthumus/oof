<?php

namespace Tests\Concerns;

use App\Enums\AchievementSection;
use App\Enums\AchievementShelf;
use App\Enums\AchievementSide;
use App\Enums\AwardScope;
use App\Enums\AwardStatus;
use App\Enums\RecipientType;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\Driver;
use App\Models\Round;
use App\Models\Season;
use App\Models\SeasonTeam;

/**
 * Oofies for the History pages: Oofie achievements by key and side, and
 * their season awards to drivers or teams.
 */
trait BuildsOofies
{
    /**
     * The Oofie with this key, made once.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function oofie(string $key, AchievementSide $side, array $attributes = []): Achievement
    {
        return Achievement::query()->where('key', $key)->first() ?? Achievement::factory()->create([
            'key' => $key,
            'name' => str($key)->replace('_', ' ')->title()->toString(),
            'section' => AchievementSection::Oofies,
            'shelf' => AchievementShelf::Oofies,
            'side' => $side,
            'tier' => null,
            'scope' => AwardScope::Season,
            'description' => "{$key}: the engine's rule (a tie is shared).",
            ...$attributes,
        ]);
    }

    /**
     * A final season award of $achievement in $year, to a driver or a team.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function oofieAward(Achievement $achievement, int $year, Driver|SeasonTeam $recipient, ?string $detail = null, array $attributes = []): AchievementAward
    {
        $season = Season::query()->firstOrCreate(['year' => $year]);

        if (! Round::query()->where('season_id', $season->id)->exists()) {
            Round::factory()->for($season)->create(['round_number' => 22, 'date' => "{$year}-12-01"]);
        }

        $recipientAttributes = $recipient instanceof Driver
            ? ['recipient_type' => RecipientType::Driver, 'driver_id' => $recipient->id]
            : ['recipient_type' => RecipientType::Team, 'season_team_id' => $recipient->id];

        return AchievementAward::factory()->create([
            'achievement_id' => $achievement->id,
            'scope' => AwardScope::Season,
            'season_id' => $season->id,
            'race_session_id' => null,
            'detail' => $detail,
            'status' => AwardStatus::Final,
            ...$recipientAttributes,
            ...$attributes,
        ]);
    }
}
