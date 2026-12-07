<?php

namespace App\Filament\Tasks\Types;

use App\Filament\Resources\TyreNominations\TyreNominationResource;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskType;
use App\Models\Round;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Pirelli's tyre nominations are entered by hand (the FIA and Pirelli
 * readers are off in production): due for a round from 2023 once its race
 * is at most seven days away, done when it has a nomination. Due on the
 * Friday of the weekend.
 *
 * @extends TaskType<Round>
 */
class TyreNominationsMissing extends TaskType
{
    public const DAYS_AHEAD = 7;

    public function key(): string
    {
        return 'tyre_nominations';
    }

    public function subjects(CarbonImmutable $now): Collection
    {
        return Round::query()
            ->with(['season', 'tyreNomination'])
            ->whereHas('season', fn (Builder $season) => $season->where('year', '>=', 2023))
            ->whereDate('date', '<=', $now->addDays(self::DAYS_AHEAD)->toDateString())
            ->orderBy('date')
            ->get()
            ->keyBy(fn (Round $round): string => "round:{$round->id}");
    }

    public function isDue(mixed $subject, CarbonImmutable $now): bool
    {
        return $subject->season->year >= 2023 && $subject->date->lte($now->startOfDay()->addDays(self::DAYS_AHEAD));
    }

    public function isDone(mixed $subject): bool
    {
        return $subject->tyreNomination !== null;
    }

    public function describe(mixed $subject): DashboardTask
    {
        return new DashboardTask(
            title: 'Enter the tyre nominations',
            reason: self::roundLabel($subject).": tyre nominations missing, race on {$subject->date->format('j M')}",
            dueOn: CarbonImmutable::parse($subject->date)->subDays(2),
            url: TyreNominationResource::getUrl('create', ['round' => $subject->id]),
        );
    }

    public function canDismiss(): bool
    {
        return true;
    }
}
