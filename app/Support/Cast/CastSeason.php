<?php

namespace App\Support\Cast;

use App\Models\Season;
use App\Support\Races\RaceCalendar;

/**
 * The season the Cast page shows: the current season once its line-up is
 * in, until then the latest season with a line-up (so the page is never
 * empty between seasons). The seasons offered on /cast/{year} are the ones
 * of the Races pages.
 */
class CastSeason
{
    /**
     * The seasons with a Cast page, oldest first: the Races seasons.
     *
     * @return list<int>
     */
    public static function years(): array
    {
        return RaceCalendar::years();
    }

    /**
     * /cast for the upcoming season, /cast/{year} for the others.
     */
    public static function url(int $year): string
    {
        return $year === RaceCalendar::currentYear() ? route('cast') : route('cast.season', ['year' => $year]);
    }

    public static function current(): ?Season
    {
        return Season::query()
            ->whereBetween('year', [RaceCalendar::firstYear(), RaceCalendar::currentYear()])
            ->whereHas('seasonDrivers')
            ->orderByDesc('year')
            ->first();
    }
}
