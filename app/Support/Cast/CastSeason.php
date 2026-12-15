<?php

namespace App\Support\Cast;

use App\Models\Season;
use App\Support\Races\RaceCalendar;

/**
 * The season the Cast page shows: the current season once its line-up is
 * in, until then the latest season with a line-up (so the page is never
 * empty between seasons).
 */
class CastSeason
{
    public static function current(): ?Season
    {
        return Season::query()
            ->whereBetween('year', [RaceCalendar::firstYear(), RaceCalendar::currentYear()])
            ->whereHas('seasonDrivers')
            ->orderByDesc('year')
            ->first();
    }
}
