<?php

namespace App\Support\Races;

use App\Enums\RecipientType;
use App\Models\AchievementAward;
use App\Models\Driver;
use App\Models\SeasonTeam;
use Carbon\CarbonInterface;

/**
 * Who earned a stamp, as the pages show them: a driver (nickname, car
 * number, team colour, headshot, driver page), a team or the Safety Car.
 * A driver not yet revealed is hidden: "???", no number, a silhouette and
 * no link.
 */
class Earner
{
    /**
     * For an earner whose team has no colour.
     */
    public const string NEUTRAL_COLOUR = '#5e564d';

    public const string HIDDEN_LABEL = '???';

    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly ?int $number,
        public readonly string $colour,
        public readonly ArtImage $headshot,
        public readonly bool $hidden = false,
        public readonly ?string $url = null,
    ) {}

    public static function of(AchievementAward $award): self
    {
        $colour = self::colourOf($award->seasonTeam);

        return match ($award->recipient_type) {
            RecipientType::Team => new self(
                'team:'.$award->team_id,
                $award->seasonTeam->name ?? $award->team->name ?? 'Team',
                null,
                $colour,
                Artwork::teamHeadshot($award->team),
            ),
            RecipientType::SafetyCar => new self('safety-car', 'Safety Car', null, '#dda735', Artwork::safetyCarHeadshot()),
            default => self::driver(
                $award->driver,
                $award->driverEntry?->car_number ?? $award->driver?->numberIn($award->round?->season?->year),
                $colour,
                $award->occurred_on,
                $award->round?->season?->year,
            ),
        };
    }

    /**
     * A driver as the pages show him, with a link to his driver page for
     * that season.
     */
    public static function driver(Driver $driver, ?int $number, string $colour, ?CarbonInterface $date = null, ?int $year = null): self
    {
        if (! $driver->isRevealed()) {
            return new self('driver:'.$driver->id, self::HIDDEN_LABEL, null, $colour, Artwork::driverHeadshot($driver), hidden: true);
        }

        $url = $year === null || $year < RaceCalendar::firstYear()
            ? null
            : route('cast.driver', ['slug' => $driver->castSlug(), 'year' => $year]);

        return new self(
            'driver:'.$driver->id,
            PublicNickname::for($driver, $date, $number),
            $number,
            $colour,
            Artwork::driverHeadshot($driver),
            url: $url,
        );
    }

    public static function colourOf(?SeasonTeam $seasonTeam): string
    {
        return $seasonTeam?->pageColour()['colour'] ?? self::NEUTRAL_COLOUR;
    }
}
