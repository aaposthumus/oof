<?php

namespace App\Normalizers\OpenF1;

use App\Models\StartingGridSlot;
use App\Normalizers\OpenF1\Support\OpenF1Time;
use App\Normalizers\OpenF1\Support\SessionContext;

/**
 * OpenF1's starting grid, keyed by the qualifying (or sprint qualifying)
 * session it follows from. It is fetched again before the race, so grid
 * penalties issued after qualifying are picked up.
 */
class StartingGridNormalizer extends SessionDataNormalizer
{
    public function endpoint(): string
    {
        return 'starting_grid';
    }

    protected function model(): string
    {
        return StartingGridSlot::class;
    }

    protected function uniqueBy(): array
    {
        return ['driver_number'];
    }

    protected function rows(array $payload, SessionContext $context): array
    {
        $rows = [];

        foreach ($payload as $slot) {
            if (! isset($slot['driver_number'], $slot['position'])) {
                continue;
            }

            $rows[$slot['driver_number']] = [
                'driver_number' => $slot['driver_number'],
                'driver_entry_id' => $context->entryIdFor($slot['driver_number']),
                'position' => $slot['position'],
                'lap_duration_millis' => OpenF1Time::toMillis($slot['lap_duration'] ?? null),
            ];
        }

        return array_values($rows);
    }
}
