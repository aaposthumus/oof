<?php

namespace App\Support\Cast;

use App\Models\Driver;
use App\Models\SeasonTeam;
use App\Support\Races\ArtImage;
use App\Support\Races\Artwork;
use App\Support\Races\Earner;

/**
 * A driver as the Cast and driver pages show him in a season: nickname (or
 * "No. 31" before he has one), number, team colour, headshot and character,
 * and his driver page; or, before his reveal, a silhouette with "???".
 */
class CastDriver
{
    public function __construct(
        public readonly Driver $driver,
        public readonly Earner $earner,
        public readonly ArtImage $character,
        public readonly int $year,
        public readonly bool $isReserve = false,
    ) {}

    public static function of(Driver $driver, ?SeasonTeam $seasonTeam, ?int $number, int $year, bool $isReserve = false): self
    {
        $earner = Earner::driver($driver, $number, Earner::colourOf($seasonTeam), null, $year);

        return new self($driver, $earner, Artwork::driverCharacter($driver, $earner->label, $year), $year, $isReserve);
    }

    public static function fromLineup(LineupEntry $entry, int $year): self
    {
        return self::of($entry->driver, $entry->seasonTeam, $entry->number, $year, $entry->isReserve);
    }

    public function hidden(): bool
    {
        return $this->earner->hidden;
    }

    public function label(): string
    {
        return $this->earner->label;
    }

    public function number(): ?int
    {
        return $this->earner->number;
    }

    public function colour(): string
    {
        return $this->earner->colour;
    }

    public function url(): ?string
    {
        return $this->earner->url;
    }
}
