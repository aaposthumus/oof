<?php

namespace App\Achievements\Support;

use App\Achievements\SessionData;
use App\Models\PitLaneVisit;
use App\RaceControl\MessageType;
use Illuminate\Support\Collection;

/**
 * Pit stops with OpenF1's stationary time (Table for One). A stop that
 * served a penalty, or a car waiting in the pit lane under a red flag (one
 * definition with Slow Food and Fine Dining: RedFlagWaits), is not a slow
 * stop.
 */
class PitStops
{
    /**
     * @return Collection<int, PitLaneVisit>
     */
    public static function countable(SessionData $data): Collection
    {
        $served = $data->messagesOfType(MessageType::PenaltyServed);
        $redFlags = $data->messagesOfType(MessageType::RedFlag);
        $redFlagLaps = RedFlagWaits::laps($data);

        return $data->pitVisits()
            ->filter(fn (PitLaneVisit $visit) => $visit->stop_duration_millis !== null && $visit->driver_entry_id !== null)
            ->reject(function (PitLaneVisit $visit) use ($served, $redFlags, $redFlagLaps) {
                $from = $visit->entered_at->copy()->subSeconds(10);
                $to = $visit->entered_at->copy()->addMilliseconds(($visit->lane_duration_millis ?? $visit->stop_duration_millis) + 120_000);

                return $served->contains(fn (ClassifiedMessage $message) => in_array($visit->driver_entry_id, $message->entryIds, true) && $message->message->issued_at->between($from, $to))
                    || ($visit->lap_number !== null
                        ? RedFlagWaits::covers($redFlagLaps, $visit->lap_number)
                        : self::waitedFrom($visit, $redFlags));
            })
            ->values();
    }

    /**
     * Without a lap: whether a red flag came out from five minutes before the
     * visit began to its end. OpenF1's pit date is the end of the visit, so
     * it began a pit lane time earlier.
     *
     * @param  Collection<int, ClassifiedMessage>  $redFlags
     */
    private static function waitedFrom(PitLaneVisit $visit, Collection $redFlags): bool
    {
        $began = $visit->entered_at->copy()->subMilliseconds($visit->lane_duration_millis ?? $visit->stop_duration_millis);

        return $redFlags->contains(fn (ClassifiedMessage $message) => $message->message->issued_at->between($began->copy()->subMinutes(5), $visit->entered_at));
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(PitLaneVisit $visit): array
    {
        return [
            'pit_lane_visit_id' => $visit->id,
            'car' => $visit->driver_number,
            'lap' => $visit->lap_number,
            'entered_at' => $visit->entered_at->format('Y-m-d H:i:s'),
            'stationary' => self::seconds($visit->stop_duration_millis),
            'pit_lane' => $visit->lane_duration_millis === null ? null : self::seconds($visit->lane_duration_millis),
        ];
    }

    public static function seconds(int $millis): string
    {
        return number_format($millis / 1000, 1).' s';
    }
}
