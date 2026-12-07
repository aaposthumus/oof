<?php

namespace App\Filament\Tasks\Types;

use App\Enums\SensitivitySource;
use App\Filament\Resources\MomentSensitivities\MomentSensitivityResource;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskType;
use App\Models\MomentSensitivity;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * A sensitivity the engine proposed after a heavy crash acts as sensitive
 * until a person confirms or dismisses it: due the day after the proposal.
 *
 * @extends TaskType<MomentSensitivity>
 */
class SensitivityProposals extends TaskType
{
    public function key(): string
    {
        return 'sensitivity_proposal';
    }

    public function subjects(CarbonImmutable $now): Collection
    {
        return MomentSensitivity::query()
            ->where('source', SensitivitySource::Engine)
            ->with('round.season')
            ->get()
            ->keyBy(fn (MomentSensitivity $sensitivity): string => "sensitivity:{$sensitivity->id}");
    }

    public function isDue(mixed $subject, CarbonImmutable $now): bool
    {
        return $subject->source === SensitivitySource::Engine;
    }

    public function isDone(mixed $subject): bool
    {
        return $subject->confirmed_at !== null || $subject->dismissed_at !== null;
    }

    public function describe(mixed $subject): DashboardTask
    {
        return new DashboardTask(
            title: 'Confirm or dismiss the proposed sensitivity',
            reason: self::roundLabel($subject->round).': the engine proposed a sensitive weekend'.($subject->note ? " ({$subject->note})" : ''),
            dueOn: CarbonImmutable::parse($subject->created_at)->addDay()->startOfDay(),
            url: MomentSensitivityResource::getUrl('index', ['filters' => ['proposals' => ['isActive' => true]]]),
        );
    }
}
