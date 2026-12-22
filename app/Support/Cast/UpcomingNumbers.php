<?php

namespace App\Support\Cast;

use App\Models\Season;
use App\Support\Races\RaceCalendar;

/**
 * Racing numbers set by hand for the upcoming season (config/cast.php,
 * 'numbers'), for the Cast page while the upcoming season has no data yet
 * and the page shows the latest season with a line-up in its place. Once
 * the upcoming season has a line-up the page shows that season, and the
 * numbers come from its race data.
 */
class UpcomingNumbers
{
    /**
     * Jolpica driver id => number, when the given season stands in for the
     * current one.
     *
     * @return array<string, int>
     */
    public static function standingInFor(Season $shown): array
    {
        if ($shown->year >= RaceCalendar::currentYear()) {
            return [];
        }

        return config('cast.numbers.'.RaceCalendar::currentYear(), []);
    }
}
