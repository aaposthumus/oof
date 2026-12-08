<?php

namespace App\Achievements\Facts\Providers;

use App\Achievements\Facts\DataSource;
use App\Achievements\Facts\Fact;
use App\Achievements\Facts\FactEvidence;
use App\Achievements\Facts\FactProvider;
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
 * PitLaneTimes).
 *
 * Attributes: lost_millis, lost_time ("+46.2 s", "+17:42.6" from a minute),
 * pit_lane_millis, normal_millis, driver (family name), race ("Canada",
 * "Canada sprint").
 *
 * Coverage: 1 when the session has its pit data (Jolpica's pit stops in a
 * Grand Prix, OpenF1 in a sprint), 0 when it does not.
 */
class PitTimeLostFacts implements FactProvider, MeasuresCoverage
{
    public function sources(): array
    {
        return [DataSource::JolpicaPitStops, DataSource::OpenF1Pit, DataSource::OpenF1RaceControl];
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
            ->map(fn (PitLaneTime $stop) => new Fact(
                type: 'pit_time_lost',
                entryId: $stop->entryId,
                instanceKey: "pit_lane:{$stop->key}",
                eventKey: "pit_lane:{$stop->key}",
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
