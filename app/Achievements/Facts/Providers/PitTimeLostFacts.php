<?php

namespace App\Achievements\Facts\Providers;

use App\Achievements\Facts\DataSource;
use App\Achievements\Facts\Fact;
use App\Achievements\Facts\FactEvidence;
use App\Achievements\Facts\FactProvider;
use App\Achievements\Facts\GatesSessions;
use App\Achievements\Facts\MeasuresCoverage;
use App\Achievements\SessionData;
use App\Achievements\Support\PitLaneTime;
use App\Achievements\Support\PitLaneTimes;
use Illuminate\Support\Collection;

/**
 * A pit stop with the time it lost against a normal stop of the race: its
 * time in the pit lane minus the race's median (a sprint: its Grand
 * Prix's), so the length of the pit lane does not matter. Stops under a red
 * flag, that served a penalty or that ended a race are left out (see
 * PitLaneTimes), and so is a garage repair: more than five minutes lost
 * (PitLaneTimes::GARAGE_MILLIS). Read by Slow Food and Fine Dining, so the
 * season's Slow Food is always one of its weekends' Fine Dining stops.
 *
 * Instance and event key: "pit:<OpenF1 visit>" when OpenF1 has the stop (as
 * Table for One keys it, so Fine Dining replaces a Table for One on the same
 * stop), else "pit_stop:<Jolpica stop>".
 *
 * Attributes: lost_millis, lost_time ("+46.2 s", "+17:42.6" from a minute),
 * pit_lane_millis, normal_millis, driver (family name), race ("Canada",
 * "Canada sprint").
 *
 * Coverage: 1 when the session has its pit data (Jolpica's pit stops in a
 * Grand Prix, OpenF1 in a sprint), 0 when it does not.
 */
class PitTimeLostFacts implements FactProvider, GatesSessions, MeasuresCoverage
{
    public function sources(): array
    {
        return [DataSource::JolpicaPitStops, DataSource::OpenF1Pit, DataSource::OpenF1RaceControl];
    }

    /**
     * Only Jolpica's pit stops must be there (for a weekend, in its Grand
     * Prix): early 2023 races have no OpenF1 pit data, and sprints read
     * OpenF1 only when it has them.
     */
    public function sessionSources(): array
    {
        return [DataSource::JolpicaPitStops];
    }

    public function availableFrom(): int
    {
        return 2023;
    }

    public function notes(): array
    {
        return [
            'Pit lane time from Jolpica in Grands Prix (complete from 2011) and from OpenF1 in sprints, which Jolpica has no pit stops for.',
            'Red flag and penalty stops are found through OpenF1 race control, from 2023.',
        ];
    }

    public function facts(SessionData $data): Collection
    {
        $normal = PitLaneTimes::normal($data);

        if ($normal === null) {
            return collect();
        }

        return PitLaneTimes::countable($data)
            ->reject(fn (PitLaneTime $stop) => PitLaneTimes::isGarageVisit($stop, $normal))
            ->map(fn (PitLaneTime $stop) => new Fact(
                type: 'pit_time_lost',
                entryId: $stop->entryId,
                instanceKey: $stop->eventKey,
                eventKey: $stop->eventKey,
                attributes: [
                    'lost_millis' => $stop->laneMillis - $normal,
                    'lost_time' => ($stop->laneMillis >= $normal ? '+' : '-').PitLaneTimes::format($stop->laneMillis - $normal),
                    'pit_lane_millis' => $stop->laneMillis,
                    'normal_millis' => $normal,
                    'driver' => fn () => $data->entry($stop->entryId)?->driver?->family_name,
                    'race' => $data->shortName(),
                ],
                evidence: FactEvidence::rows($stop->source, [[...$stop->row, 'normal' => PitLaneTimes::format($normal)]]),
            ))
            ->values();
    }

    public function coverage(SessionData $data): ?float
    {
        $measured = PitLaneTimes::isMeasured($data);

        return $measured === null ? null : (float) $measured;
    }
}
