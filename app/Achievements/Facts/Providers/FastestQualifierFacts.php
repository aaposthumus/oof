<?php

namespace App\Achievements\Facts\Providers;

use App\Achievements\Facts\DataSource;
use App\Achievements\Facts\Fact;
use App\Achievements\Facts\FactEvidence;
use App\Achievements\Facts\FactProvider;
use App\Achievements\Facts\GatesSessions;
use App\Achievements\SessionData;
use App\Achievements\Support\Finish;
use App\Enums\SessionType;
use App\Models\DriverEntry;
use App\Models\StartingGridSlot;
use Illuminate\Support\Collection;

/**
 * Where the fastest qualifier started the Grand Prix (Clipped Wings): one
 * fact in a Grand Prix, on the race car of the driver P1 in the qualifying
 * classification, when that car started the race.
 *
 * The start is the pit lane when Jolpica's grid is 0 (a pit lane start is
 * decided on race day, so the OpenF1 grid misses it), otherwise the
 * driver's slot on the OpenF1 starting grid (2023 on, grid penalties
 * applied), otherwise Jolpica's grid. From P1 in qualifying only the
 * driver's own penalty moves them back.
 *
 * On the 2021 and 2022 sprint weekends (a sprint and no sprint qualifying)
 * the sprint set the Grand Prix grid. In 2021 pole went to the sprint
 * winner (decided by the owner on 1 December 2026), so there the fact is
 * on the sprint winner instead; the 2022 ones give no fact.
 *
 * Attributes: grid (the starting position, 0 for the pit lane), start
 * ("P6", or "from the pit lane"), on_pole (started first). Without a known
 * starting position there is no fact.
 */
class FastestQualifierFacts implements FactProvider, GatesSessions
{
    /**
     * Seasons whose sprint weekends gave pole to the sprint winner.
     */
    public const SPRINT_WINNER_POLE_SEASONS = [2021];

    public function sources(): array
    {
        return [DataSource::JolpicaResults, DataSource::JolpicaQualifying];
    }

    /**
     * Qualifying is read from the round's qualifying session, so only the race's own results decide the session.
     */
    public function sessionSources(): array
    {
        return [DataSource::JolpicaResults];
    }

    public function availableFrom(): int
    {
        return 1994;
    }

    public function notes(): array
    {
        return [
            'The starting position comes from the OpenF1 starting grid (2023 on), otherwise Jolpica\'s grid; a pit lane start from Jolpica (grid 0).',
            'The size of a grid penalty is not in the data (race control does not announce them), so the detail is the starting position.',
            'On the 2021 sprint weekends the sprint winner stands in for the fastest qualifier (pole went to the sprint winner); not on the 2022 sprint weekends.',
        ];
    }

    public function facts(SessionData $data): Collection
    {
        if ($data->type() !== SessionType::Race) {
            return collect();
        }

        $gridSetBySprint = self::gridSetBySprint($data);

        if ($gridSetBySprint && ! in_array($data->year(), self::SPRINT_WINNER_POLE_SEASONS, true)) {
            return collect();
        }

        $qualifying = $data->roundSession(SessionType::Qualifying);
        $fastest = $gridSetBySprint
            ? $data->roundSession(SessionType::Sprint)?->resultEntries()->first(fn (DriverEntry $entry) => $entry->result->position === 1)
            : $qualifying?->entries->first(fn (DriverEntry $entry) => $entry->qualifyingResult?->position === 1);
        $car = $fastest === null ? null : $data->resultEntries()
            ->first(fn (DriverEntry $entry) => $entry->driver_id === $fastest->driver_id && ! in_array($entry->id, $data->setAsideEntryIds(), true));

        if ($car === null || Finish::didNotStart($car->result)) {
            return collect();
        }

        $grid = self::startedFrom($car, $fastest, $qualifying);

        if ($grid === null) {
            return collect();
        }

        $earned = $gridSetBySprint ? 'Won the sprint' : 'P1 in qualifying';

        return collect([new Fact(
            type: 'fastest_qualifier',
            entryId: $car->id,
            instanceKey: 'fastest_qualifier',
            eventKey: "fastest_qualifier:{$car->id}",
            attributes: [
                'grid' => $grid,
                'start' => $grid === 0 ? 'from the pit lane' : "P{$grid}",
                'on_pole' => $grid === 1,
            ],
            evidence: FactEvidence::results([$fastest, $car], $grid === 0
                ? "{$earned}; started from the pit lane."
                : "{$earned}; started P{$grid}."),
        )]);
    }

    /**
     * The starting position: 0 for the pit lane, else the starting grid slot, else Jolpica's grid.
     */
    private static function startedFrom(DriverEntry $car, DriverEntry $fastest, ?SessionData $qualifying): ?int
    {
        if ($car->result->grid !== null && (int) $car->result->grid === 0) {
            return 0;
        }

        $slot = $qualifying?->startingGrid()->first(fn (StartingGridSlot $slot) => $slot->driver_entry_id === $fastest->id);

        return $slot !== null ? (int) $slot->position : ($car->result->grid === null ? null : (int) $car->result->grid);
    }

    /**
     * The 2021 and 2022 sprint weekends: a sprint without sprint qualifying, whose finish set the Grand Prix grid.
     */
    private static function gridSetBySprint(SessionData $data): bool
    {
        return $data->roundSession(SessionType::Sprint) !== null && $data->roundSession(SessionType::SprintQualifying) === null;
    }
}
