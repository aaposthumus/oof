<?php

namespace App\Filament\Tasks\Types;

use App\Enums\DriverRole;
use App\Enums\NicknameStatus;
use App\Filament\Resources\DriverNicknames\DriverNicknameResource;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskType;
use App\Models\Round;
use App\Models\SeasonDriver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Every driver on the grid has a nickname, written by a person: a race
 * driver on the roster of the current or a later season without an active
 * nickname (a draft counts) needs one a week before their first round.
 * Dismiss it for a one-off stand-in.
 *
 * @extends TaskType<SeasonDriver>
 */
class DriversWithoutNickname extends TaskType
{
    public function key(): string
    {
        return 'driver_nickname';
    }

    public function subjects(CarbonImmutable $now): Collection
    {
        return SeasonDriver::query()
            ->where('role', DriverRole::RaceDriver)
            ->whereHas('season', fn (Builder $season) => $season->where('year', '>=', $now->year))
            ->with(['season', 'driver.nicknames'])
            ->get()
            ->unique(fn (SeasonDriver $seasonDriver): string => "{$seasonDriver->season_id}:{$seasonDriver->driver_id}")
            ->keyBy(fn (SeasonDriver $seasonDriver): string => "driver:{$seasonDriver->driver_id}:{$seasonDriver->season->year}");
    }

    public function isDue(mixed $subject, CarbonImmutable $now): bool
    {
        return $subject->role === DriverRole::RaceDriver;
    }

    public function isDone(mixed $subject): bool
    {
        return $subject->driver->nicknames->contains(fn ($nickname): bool => $nickname->status === NicknameStatus::Active);
    }

    public function describe(mixed $subject): DashboardTask
    {
        $firstRound = Round::query()
            ->where('season_id', $subject->season_id)
            ->where('round_number', $subject->first_round_number ?? 1)
            ->value('date');

        return new DashboardTask(
            title: 'Write a nickname',
            reason: "{$subject->driver->given_name} {$subject->driver->family_name}: race driver in {$subject->season->year} without a nickname",
            dueOn: ($firstRound === null ? CarbonImmutable::create($subject->season->year) : CarbonImmutable::parse($firstRound))->subDays(7),
            url: DriverNicknameResource::getUrl('create'),
        );
    }

    public function canDismiss(): bool
    {
        return true;
    }
}
