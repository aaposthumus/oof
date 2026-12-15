<?php

namespace App\Support\Races;

use App\Enums\RecipientType;
use App\Models\AchievementAward;

/**
 * Who earned a stamp, as the pages show them: a driver (nickname, car
 * number, team colour, headshot), a team or the Safety Car.
 */
class Earner
{
    /**
     * For an earner whose team has no colour.
     */
    public const string NEUTRAL_COLOUR = '#5e564d';

    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly ?int $number,
        public readonly string $colour,
        public readonly ArtImage $headshot,
    ) {}

    public static function of(AchievementAward $award): self
    {
        $colour = $award->seasonTeam?->pageColour()['colour'] ?? self::NEUTRAL_COLOUR;

        return match ($award->recipient_type) {
            RecipientType::Team => new self(
                'team:'.$award->team_id,
                $award->seasonTeam->name ?? $award->team->name ?? 'Team',
                null,
                $colour,
                Artwork::teamHeadshot($award->team),
            ),
            RecipientType::SafetyCar => new self('safety-car', 'Safety Car', null, '#dda735', Artwork::safetyCarHeadshot()),
            default => new self(
                'driver:'.$award->driver_id,
                PublicNickname::for($award->driver, $award->occurred_on),
                $award->driverEntry?->car_number ?? $award->driver?->permanent_number,
                $colour,
                Artwork::driverHeadshot($award->driver),
            ),
        };
    }
}
