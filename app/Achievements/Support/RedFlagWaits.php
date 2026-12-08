<?php

namespace App\Achievements\Support;

use App\Achievements\SessionData;
use App\RaceControl\MessageType;
use Illuminate\Support\Collection;

/**
 * One definition of a red flag wait, shared by Table for One (OpenF1's
 * stationary time) and the time lost of Slow Food and Fine Dining: a stop on
 * the lap of a red flag message or the lap before or after. The message
 * carries the leader's lap; a car a lap down comes in on the lap before.
 * Laps, not times: early 2023 Jolpica stops have no timestamp, and OpenF1's
 * pit date is the end of the visit, not its start.
 */
final class RedFlagWaits
{
    /**
     * The laps of the session's red flag messages.
     *
     * @return Collection<int, int>
     */
    public static function laps(SessionData $data): Collection
    {
        return $data->messagesOfType(MessageType::RedFlag)
            ->map(fn (ClassifiedMessage $message) => $message->message->lap_number)
            ->filter(fn (?int $lap) => $lap !== null)
            ->values();
    }

    /**
     * Whether a stop that came in on this lap waited out a red flag.
     *
     * @param  Collection<int, int>  $redFlagLaps  From laps()
     */
    public static function covers(Collection $redFlagLaps, int $lap): bool
    {
        return $redFlagLaps->contains(fn (int $redFlagLap) => abs($lap - $redFlagLap) <= 1);
    }
}
