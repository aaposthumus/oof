<?php

namespace App\Achievements\Facts\Predicates;

use App\Achievements\Facts\DataSource;
use App\Achievements\Facts\Fact;
use App\Achievements\Facts\Predicate;
use App\Achievements\SessionData;
use App\Achievements\Support\Finish;
use App\Enums\SessionType;
use App\Models\StartingGridSlot;

/**
 * Read on a qualifying fact: the driver started the round's race no lower
 * than he qualified, so no grid penalty or pit-lane start moved him back.
 * The grid is the race's Jolpica grid once the race is in (0 is a pit-lane
 * start, so lower), else the OpenF1 starting grid with penalties applied.
 * A driver who did not start the race was not moved back. Until either
 * grid is known it does not hold: the achievement waits for the grid.
 */
class NoGridDrop implements Predicate
{
    public function sources(): array
    {
        return [DataSource::JolpicaResults];
    }

    public function availableFrom(): int
    {
        return 1950;
    }

    public function notes(): array
    {
        return ['Waits for the race grid: Jolpica\'s race results, or before them the OpenF1 starting grid (2023 on).'];
    }

    public function test(Fact $fact, SessionData $data): bool
    {
        $qualified = $fact->get('position');
        $driverId = $data->entry($fact->entryId)?->driver_id;
        $race = $data->roundSession(SessionType::Race);
        $raceEntry = $driverId === null ? null : $race?->entryOfDriver($driverId);

        if ($qualified === null || $raceEntry === null) {
            return false;
        }

        if ($raceEntry->result !== null) {
            if (Finish::didNotStart($raceEntry->result)) {
                return true;
            }

            $grid = (int) $raceEntry->result->grid;

            return $grid !== 0 && $grid <= $qualified;
        }

        $slot = $race->startingGrid()->first(fn (StartingGridSlot $slot) => $slot->driver_entry_id === $raceEntry->id);

        return $slot !== null && $slot->position <= $qualified;
    }
}
