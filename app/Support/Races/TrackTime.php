<?php

namespace App\Support\Races;

use App\Models\Round;
use Carbon\CarbonImmutable;

/**
 * Clock times at the track: its time zone (config races.circuit_timezones),
 * for the dates on the page and for the no-JavaScript fallback of every
 * clock time ("15:00 local time, Monaco"). With JavaScript the visitor's
 * own time zone is shown instead.
 */
class TrackTime
{
    public static function zone(Round $round): string
    {
        return config('races.circuit_timezones.'.$round->circuit?->jolpica_circuit_id) ?? 'UTC';
    }

    public static function local(Round $round, CarbonImmutable $moment): CarbonImmutable
    {
        return $moment->setTimezone(self::zone($round));
    }

    /**
     * The place named in the fallback: "Monaco", "Great Britain".
     */
    public static function place(Round $round): string
    {
        return $round->short_name !== '' ? $round->short_name : $round->name;
    }

    /**
     * "15:00 local time, Monaco", with the weekday first when asked: "Sun 15:00 local time, Monaco".
     */
    public static function fallback(Round $round, CarbonImmutable $moment, bool $weekday = false): string
    {
        $local = self::local($round, $moment);
        $zone = self::zone($round) === 'UTC' ? 'UTC' : 'local time, '.self::place($round);

        return ($weekday ? $local->format('D').' ' : '').$local->format('H:i').' '.$zone;
    }

    /**
     * The weekend's dates at the track: "28–30 May 2027", "31 May – 2 June 2027".
     */
    public static function dateRange(CarbonImmutable $from, CarbonImmutable $to, bool $withYear = true): string
    {
        $year = $withYear ? ' '.$to->format('Y') : '';

        if ($from->isSameDay($to)) {
            return $to->format('j F').$year;
        }

        if ($from->isSameMonth($to)) {
            return $from->format('j').'–'.$to->format('j F').$year;
        }

        return $from->format('j F').' – '.$to->format('j F').$year;
    }
}
