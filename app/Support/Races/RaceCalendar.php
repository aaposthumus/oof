<?php

namespace App\Support\Races;

use App\Models\Round;
use App\Models\Season;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The seasons the Races pages serve and their rounds: the current season on
 * /races, the archive seasons on /races/{year}, a round on
 * /races/{year}/{slug}. The slug is the race name without "Grand Prix".
 */
class RaceCalendar
{
    public static function currentYear(): int
    {
        return (int) config('races.current_season');
    }

    public static function firstYear(): int
    {
        return (int) config('races.first_archive_season');
    }

    public static function isServed(int $year): bool
    {
        return $year >= self::firstYear() && $year <= self::currentYear();
    }

    public static function isArchive(int $year): bool
    {
        return $year < self::currentYear();
    }

    /**
     * Every served season, oldest first.
     *
     * @return list<int>
     */
    public static function years(): array
    {
        return range(self::firstYear(), self::currentYear());
    }

    /**
     * "monaco", "mexico-city", "70th-anniversary".
     */
    public static function slug(Round $round): string
    {
        return Str::slug(trim(preg_replace('/\s*Grand Prix\s*/i', ' ', $round->name)));
    }

    public static function seasonUrl(int $year): string
    {
        return $year === self::currentYear() ? route('races') : route('races.season', ['year' => $year]);
    }

    public static function roundUrl(Round $round): string
    {
        return route('races.show', ['year' => $round->season->year, 'slug' => self::slug($round)]);
    }

    /**
     * The headline and intro written for the season.
     *
     * @return array{headline: string|null, intro: string|null}
     */
    public static function seasonText(int $year): array
    {
        $text = config("races.seasons.{$year}", []);

        return ['headline' => $text['headline'] ?? null, 'intro' => $text['intro'] ?? null];
    }

    public function season(int $year): ?Season
    {
        return Season::query()->where('year', $year)->first();
    }

    /**
     * The season's rounds in calendar order, with their circuit and sessions.
     *
     * @return Collection<int, Round>
     */
    public function rounds(?Season $season): Collection
    {
        if ($season === null) {
            return collect();
        }

        return $season->rounds()
            ->with(['season', 'circuit', 'raceSessions.openF1Session'])
            ->orderBy('round_number')
            ->get();
    }

    public function findRound(int $year, string $slug): ?Round
    {
        return $this->rounds($this->season($year))->first(fn (Round $round): bool => self::slug($round) === $slug);
    }
}
