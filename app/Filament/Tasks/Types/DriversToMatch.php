<?php

namespace App\Filament\Tasks\Types;

use App\Enums\DriverMatchStatus;
use App\Filament\Resources\UnmatchedDrivers\UnmatchedDriverResource;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskType;
use App\Models\UnmatchedDriver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * A driver an import did not know: his results, qualifying, standings and
 * laps are skipped until he is linked to an existing driver or confirmed
 * as new. Due at once.
 *
 * @extends TaskType<UnmatchedDriver>
 */
class DriversToMatch extends TaskType
{
    public function key(): string
    {
        return 'driver_match';
    }

    public function subjects(CarbonImmutable $now): Collection
    {
        return UnmatchedDriver::query()
            ->where('status', DriverMatchStatus::NeedsMatching)
            ->orderBy('created_at')
            ->get()
            ->keyBy(fn (UnmatchedDriver $driver): string => "jolpica:{$driver->jolpica_driver_id}");
    }

    public function isDue(mixed $subject, CarbonImmutable $now): bool
    {
        return true;
    }

    public function isDone(mixed $subject): bool
    {
        return $subject->status !== DriverMatchStatus::NeedsMatching;
    }

    public function describe(mixed $subject): DashboardTask
    {
        return new DashboardTask(
            title: 'Match a driver the import did not know',
            reason: "{$subject->name()} ({$subject->jolpica_driver_id}, ".implode(', ', $subject->seasons).'): his rows are skipped until he is linked or confirmed as new',
            dueOn: CarbonImmutable::parse($subject->created_at)->startOfDay(),
            url: UnmatchedDriverResource::getUrl(),
        );
    }
}
