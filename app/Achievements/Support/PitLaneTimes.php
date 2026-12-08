<?php

namespace App\Achievements\Support;

use App\Achievements\SessionData;
use App\Enums\SessionType;
use App\Models\DriverEntry;
use App\Models\PitLaneVisit;
use App\Models\PitStop;
use App\Models\Result;
use App\RaceControl\MessageType;
use Illuminate\Support\Collection;

/**
 * The pit stops of a race or sprint with their time in the pit lane (pit
 * entry to pit exit), the measure of Slow Food: Jolpica's pit stop
 * durations in a Grand Prix, complete from 2011; OpenF1's pit lane times in
 * a sprint, as Jolpica has no sprint pit stops (the two agree to the tenth
 * wherever both exist).
 *
 * Countable leaves out what is no slow service:
 * - a stop under a red flag: on the lap of a red flag message or the lap
 *   before or after (the message carries the leader's lap);
 * - a stop that served a penalty: a car's first stop on or after the lap of
 *   each time, stop-go or drive-through penalty it was given (a time
 *   penalty is served at the next stop, if there is one);
 * - a retirement stop: the car retired without racing another full lap, one
 *   that neither starts nor ends in the pit lane.
 * The fact provider also leaves out a garage repair: more than GARAGE_MILLIS
 * lost against a normal stop.
 *
 * A normal stop is the median pit lane time of the countable stops of the
 * Grand Prix, garage visits left out. A sprint has too few stops for a median of its own, so it
 * takes its Grand Prix's: the same pit lane.
 */
final class PitLaneTimes
{
    /**
     * More time lost than this is a garage repair, not a pit stop: it never
     * counts (Slow Food, Fine Dining). Nose and wing changes at the box lose
     * a minute or two.
     */
    public const GARAGE_MILLIS = 300_000;

    private const PENALTIES = [MessageType::TimePenalty, MessageType::StopGoPenalty, MessageType::DriveThroughPenalty];

    /**
     * @return Collection<int, PitLaneTime>
     */
    public static function countable(SessionData $data): Collection
    {
        $stops = self::stops($data);
        $redFlagLaps = $data->messagesOfType(MessageType::RedFlag)
            ->map(fn (ClassifiedMessage $message) => $message->message->lap_number)
            ->filter(fn (?int $lap) => $lap !== null)
            ->values();
        $raced = $stops->reject(fn (PitLaneTime $stop) => $redFlagLaps->contains(fn (int $lap) => abs($stop->lap - $lap) <= 1))->values();
        $served = self::penaltyStops($data, $raced);

        return $raced
            ->reject(fn (PitLaneTime $stop) => in_array($stop->key, $served, true) || self::isRetirementStop($stop, $stops, $data))
            ->values();
    }

    /**
     * The pit lane time of a normal stop in the session, in milliseconds; null
     * when it cannot be measured.
     */
    public static function normal(SessionData $data): ?int
    {
        if ($data->type() === SessionType::Sprint) {
            $grandPrix = $data->roundSession(SessionType::Race);

            return $grandPrix === null ? null : self::normal($grandPrix);
        }

        $lanes = self::countable($data)->map(fn (PitLaneTime $stop) => $stop->laneMillis);
        $median = $lanes->median();

        if ($median === null) {
            return null;
        }

        // A garage visit is no normal stop either: take the median again without them.
        return (int) round($lanes->reject(fn (int $lane) => $lane - $median > self::GARAGE_MILLIS)->median());
    }

    /**
     * Whether the stop lost more than a pit stop can: a garage repair.
     */
    public static function isGarageVisit(PitLaneTime $stop, int $normal): bool
    {
        return $stop->laneMillis - $normal > self::GARAGE_MILLIS;
    }

    /**
     * Whether the session has the pit data to measure it: a Grand Prix its
     * Jolpica pit stops (none at all means none were published), a sprint
     * OpenF1 data and, when a car stopped, its Grand Prix's normal stop. Null
     * when no lap was raced.
     */
    public static function isMeasured(SessionData $data): ?bool
    {
        if (! $data->resultEntries()->contains(fn (DriverEntry $entry) => ($entry->result?->laps_completed ?? 0) > 0)) {
            return null;
        }

        if ($data->type() !== SessionType::Sprint) {
            return $data->pitStops()->isNotEmpty();
        }

        if ($data->pitVisits()->isEmpty()) {
            return $data->laps()->isNotEmpty();
        }

        return self::normal($data) !== null;
    }

    /**
     * A duration as "46.2 s", or "1:04.8" from a minute up.
     */
    public static function format(int $millis): string
    {
        $tenths = (int) round(abs($millis) / 100);

        return $tenths < 600
            ? sprintf('%d.%d s', intdiv($tenths, 10), $tenths % 10)
            : sprintf('%d:%02d.%d', intdiv($tenths, 600), intdiv($tenths % 600, 10), $tenths % 10);
    }

    /**
     * Every stop of the session with a pit lane time, in order.
     *
     * @return Collection<int, PitLaneTime>
     */
    private static function stops(SessionData $data): Collection
    {
        if ($data->type() === SessionType::Sprint) {
            return $data->pitVisits()
                ->filter(fn (PitLaneVisit $visit) => $visit->driver_entry_id !== null && $visit->lap_number !== null && $visit->lane_duration_millis !== null)
                ->map(fn (PitLaneVisit $visit) => new PitLaneTime("openf1:{$visit->id}", "pit:{$visit->id}", $visit->driver_entry_id, $visit->lap_number, $visit->lane_duration_millis, 'openf1', [
                    'pit_lane_visit_id' => $visit->id,
                    'car' => $visit->driver_number,
                    'lap' => $visit->lap_number,
                    'entered_at' => $visit->entered_at->format('Y-m-d H:i:s'),
                    'pit_lane' => self::format($visit->lane_duration_millis),
                ]))
                ->values();
        }

        $visits = $data->pitVisits()->whereNotNull('pit_stop_id')->keyBy('pit_stop_id');

        return $data->pitStops()
            ->filter(fn (PitStop $stop) => $stop->duration_millis !== null)
            ->map(fn (PitStop $stop) => new PitLaneTime("jolpica:{$stop->id}", $visits->has($stop->id) ? "pit:{$visits->get($stop->id)->id}" : "pit_stop:{$stop->id}", $stop->driver_entry_id, $stop->lap, $stop->duration_millis, 'jolpica', [
                'pit_stop_id' => $stop->id,
                'stop' => $stop->stop,
                'lap' => $stop->lap,
                'pit_lane' => self::format($stop->duration_millis),
            ]))
            ->values();
    }

    /**
     * The keys of the stops that served a penalty: per penalty, the car's
     * first stop on or after the lap it was given.
     *
     * @param  Collection<int, PitLaneTime>  $stops
     * @return list<string>
     */
    private static function penaltyStops(SessionData $data, Collection $stops): array
    {
        return $data->messagesOfType(...self::PENALTIES)
            ->filter(fn (ClassifiedMessage $message) => $message->message->lap_number !== null)
            ->flatMap(fn (ClassifiedMessage $message) => collect($message->entryIds)->map(
                fn (int $entryId) => $stops->first(fn (PitLaneTime $stop) => $stop->entryId === $entryId && $stop->lap >= $message->message->lap_number)?->key,
            ))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Whether the car retired without racing a full lap after the stop: every
     * lap it completed afterwards was an out-lap or an in-lap.
     *
     * @param  Collection<int, PitLaneTime>  $stops  Every stop of the session
     */
    private static function isRetirementStop(PitLaneTime $stop, Collection $stops, SessionData $data): bool
    {
        $result = $data->entry($stop->entryId)?->result;

        if (! $result instanceof Result || $result->laps_completed === null || ! Finish::retired($result)) {
            return false;
        }

        $inLaps = $stops->where('entryId', $stop->entryId)->pluck('lap')->all();

        for ($lap = $stop->lap + 1; $lap <= $result->laps_completed; $lap++) {
            if (! in_array($lap, $inLaps, true) && ! in_array($lap - 1, $inLaps, true)) {
                return false;
            }
        }

        return true;
    }
}
