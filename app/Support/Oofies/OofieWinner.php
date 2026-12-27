<?php

namespace App\Support\Oofies;

use App\Enums\RecipientType;
use App\Models\AchievementAward;
use App\Support\Races\Earner;
use App\Support\Races\SeasonAwardDetail;

/**
 * One winner of an Oofie in a season: who (a driver by nickname, with a
 * link to his driver page for that season, or a team as the site shows
 * teams) and what it was for, from SeasonAwardDetail.
 */
class OofieWinner
{
    public function __construct(
        public readonly AchievementAward $award,
        public readonly Earner $earner,
        public readonly string $detail,
    ) {}

    public static function of(AchievementAward $award, int $year): self
    {
        return new self($award, self::earnerOf($award, $year), SeasonAwardDetail::detail($award));
    }

    /**
     * A season award has no round, so a driver gets the season's year for
     * his link and number in place of the round's.
     */
    public static function earnerOf(AchievementAward $award, int $year): Earner
    {
        if ($award->recipient_type !== RecipientType::Driver || $award->driver === null) {
            return Earner::of($award);
        }

        return Earner::driver(
            $award->driver,
            $award->driverEntry?->car_number ?? $award->driver->numberIn($year),
            Earner::colourOf($award->seasonTeam),
            $award->occurred_on,
            $year,
        )->withTeam($award->seasonTeam);
    }
}
