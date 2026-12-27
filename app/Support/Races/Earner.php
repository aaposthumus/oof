<?php

namespace App\Support\Races;

use App\Enums\RecipientType;
use App\Models\AchievementAward;
use App\Models\Driver;
use App\Models\DriverEntry;
use App\Models\SeasonTeam;
use Carbon\CarbonInterface;

/**
 * Who earned a stamp, as the pages show them: a driver (nickname, car
 * number, team colour, headshot, driver page), a team or the Safety Car.
 * A team never shows under its real name: it shows under its pun name,
 * or, without one, as its drivers' nicknames in that session.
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
        public readonly ?string $teamPunName = null,
    ) {}

    /**
     * The same earner with the pun name of the driver's team, where it has
     * none yet: never the real name, and nothing before his reveal.
     */
    public function withTeam(?SeasonTeam $seasonTeam): self
    {
        if ($this->hidden || $this->teamPunName !== null || blank($seasonTeam?->pun_name)) {
            return $this;
        }

        return new self($this->key, $this->label, $this->number, $this->colour, $this->headshot, $this->hidden, $this->url, $seasonTeam->pun_name);
    }

    public static function of(AchievementAward $award): self
    {
        $colour = self::colourOf($award->seasonTeam);

        return match ($award->recipient_type) {
            RecipientType::Team => new self(
                'team:'.$award->team_id,
                self::teamLabel($award),
                null,
                $colour,
                Artwork::teamHeadshot($award->seasonTeam),
            ),
            RecipientType::SafetyCar => new self('safety-car', 'Safety Car', null, '#dda735', Artwork::safetyCarHeadshot()),
            default => self::driver(
                $award->driver,
                $award->driverEntry?->car_number ?? $award->driver?->numberIn($award->round?->season?->year),
                $colour,
                $award->occurred_on,
                $award->round?->season?->year,
            )->withTeam($award->seasonTeam),
        };
    }

    /**
     * A team as visitors see it: its pun name, else its revealed drivers'
     * nicknames ("GoldRush & Anchor"), else just "Team".
     */
    public static function teamLabel(AchievementAward $award): string
    {
        if (filled($award->seasonTeam?->pun_name)) {
            return $award->seasonTeam->pun_name;
        }

        $drivers = self::teamDrivers($award);

        return $drivers === [] ? 'Team' : implode(' & ', $drivers);
    }

    /**
     * The nicknames of the team's revealed drivers in the award's session,
     * by car number.
     *
     * @return list<string>
     */
    public static function teamDrivers(AchievementAward $award): array
    {
        return self::driversOf((int) $award->race_session_id, (int) $award->season_team_id, $award->occurred_on, $award->round?->season?->year);
    }

    /**
     * @return list<string>
     */
    private static function driversOf(int $raceSessionId, int $seasonTeamId, ?CarbonInterface $date, ?int $year): array
    {
        return once(fn (): array => DriverEntry::query()
            ->where('race_session_id', $raceSessionId)
            ->where('season_team_id', $seasonTeamId)
            ->with('driver.nicknames')
            ->orderBy('car_number')
            ->get()
            ->map(fn (DriverEntry $entry): self => self::driver($entry->driver, $entry->car_number, self::NEUTRAL_COLOUR, $date, $year))
            ->reject(fn (self $earner): bool => $earner->hidden)
            ->map(fn (self $earner): string => $earner->label)
            ->values()
            ->all());
    }

    /**
     * A driver as the pages show him, with a link to his driver page for
     * that season.
     */
    public static function driver(Driver $driver, ?int $number, string $colour, ?CarbonInterface $date = null, ?int $year = null): self
    {
        if (! $driver->isRevealed()) {
            return new self('driver:'.$driver->id, self::HIDDEN_LABEL, null, $colour, Artwork::driverHeadshot($driver, $year), hidden: true);
        }

        $url = $year === null || $year < RaceCalendar::firstYear()
            ? null
            : route('cast.driver', ['slug' => $driver->castSlug(), 'year' => $year]);

        return new self(
            'driver:'.$driver->id,
            PublicNickname::for($driver, $date, $number),
            $number,
            $colour,
            Artwork::driverHeadshot($driver, $year),
            url: $url,
        );
    }

    public static function colourOf(?SeasonTeam $seasonTeam): string
    {
        return $seasonTeam?->pageColour()['colour'] ?? self::NEUTRAL_COLOUR;
    }
}
