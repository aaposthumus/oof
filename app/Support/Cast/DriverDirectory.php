<?php

namespace App\Support\Cast;

use App\Enums\NicknameStatus;
use App\Models\Driver;
use App\Models\DriverNickname;
use App\Support\Races\RaceCalendar;

/**
 * Finds the driver behind a /cast/{slug}: his current nickname, any earlier
 * nickname of his (which the page redirects to the current one), or the
 * placeholder slug "driver-{id}" of a driver without a nickname yet.
 */
class DriverDirectory
{
    public static function find(string $slug): ?Driver
    {
        if (preg_match('/^driver-(\d+)$/', $slug, $matches) === 1) {
            return Driver::query()->with('nicknames')->find((int) $matches[1]);
        }

        $nickname = DriverNickname::query()
            ->where('status', '!=', NicknameStatus::Planned)
            ->get(['id', 'driver_id', 'nickname', 'stage'])
            ->filter(fn (DriverNickname $candidate): bool => Driver::slugOf($candidate->nickname) === $slug)
            ->sortByDesc('stage')
            ->first();

        return $nickname === null ? null : Driver::query()->with('nicknames')->find($nickname->driver_id);
    }

    /**
     * The seasons the driver raced in that the site serves, oldest first.
     *
     * @return list<int>
     */
    public static function years(Driver $driver): array
    {
        return $driver->seasonDrivers()
            ->join('seasons', 'seasons.id', '=', 'season_drivers.season_id')
            ->whereBetween('seasons.year', [RaceCalendar::firstYear(), RaceCalendar::currentYear()])
            ->distinct()
            ->orderBy('seasons.year')
            ->pluck('seasons.year')
            ->map(fn ($year): int => (int) $year)
            ->all();
    }
}
