<?php

namespace App\Filament\Tasks\Types;

use App\Filament\Resources\TyreNominations\TyreNominationResource;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskType;
use App\Models\TyreNominationSuggestion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * A tyre nomination read from a Pirelli release is never used by itself:
 * an open suggestion (pending, or differing from the nomination) waits for
 * a person to confirm, correct or dismiss it.
 *
 * @extends TaskType<TyreNominationSuggestion>
 */
class TyreSuggestionsToConfirm extends TaskType
{
    public function key(): string
    {
        return 'tyre_suggestion';
    }

    public function subjects(CarbonImmutable $now): Collection
    {
        return TyreNominationSuggestion::query()
            ->open()
            ->with('round.season')
            ->get()
            ->keyBy(fn (TyreNominationSuggestion $suggestion): string => "suggestion:{$suggestion->id}");
    }

    public function isDue(mixed $subject, CarbonImmutable $now): bool
    {
        return true;
    }

    public function isDone(mixed $subject): bool
    {
        return ! $subject->status->isOpen();
    }

    public function describe(mixed $subject): DashboardTask
    {
        return new DashboardTask(
            title: 'Confirm the Pirelli tyre suggestion',
            reason: self::roundLabel($subject->round).": Pirelli says {$subject->compounds()} ({$subject->status->label()})",
            dueOn: CarbonImmutable::parse($subject->round->date)->subDays(2),
            url: TyreNominationResource::getUrl('index'),
        );
    }
}
