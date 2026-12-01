<?php

namespace App\Achievements\Facts\Predicates;

use App\Achievements\Facts\DataSource;
use App\Achievements\Facts\Fact;
use App\Achievements\Facts\Predicate;
use App\Achievements\SessionData;
use App\Achievements\Support\Poles;

/**
 * The fact's car is the session's pole car (see Poles, the one definition
 * of pole): in qualifying the Grand Prix pole, in sprint qualifying the
 * sprint pole, in a race of a round without qualifying data the grid pole.
 * It names the car, so on a shared car or a driver in two cars only the
 * credited car holds it.
 */
class OnPole implements Predicate
{
    public function sources(): array
    {
        return [DataSource::JolpicaResults, DataSource::JolpicaQualifying];
    }

    public function availableFrom(): int
    {
        return 1950;
    }

    public function notes(): array
    {
        return ['Pole is slot 1 of the OpenF1 starting grid (2023 on, grid penalties applied), otherwise the driver config/official_poles.php names, otherwise P1 in qualifying, otherwise grid 1 of the race.'];
    }

    public function test(Fact $fact, SessionData $data): bool
    {
        return $fact->entryId !== null && Poles::poleEntryId($data) === $fact->entryId;
    }
}
