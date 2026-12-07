<?php

namespace App\Filament\Tasks\Types;

use App\Enums\EvolutionStatus;
use App\Filament\Resources\NicknameEvolutions\NicknameEvolutionResource;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskType;
use App\Models\NicknameEvolution;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * A nickname evolution the engine proposed after a breakthrough waits for
 * a person to approve it with an off-season date, or dismiss it: due a
 * week after the proposal.
 *
 * @extends TaskType<NicknameEvolution>
 */
class NicknameEvolutionsToDecide extends TaskType
{
    public const DAYS = 7;

    public function key(): string
    {
        return 'nickname_evolution';
    }

    public function subjects(CarbonImmutable $now): Collection
    {
        return NicknameEvolution::query()
            ->where('status', EvolutionStatus::Proposed)
            ->with(['from', 'to', 'season'])
            ->get()
            ->keyBy(fn (NicknameEvolution $evolution): string => "evolution:{$evolution->id}");
    }

    public function isDue(mixed $subject, CarbonImmutable $now): bool
    {
        return true;
    }

    public function isDone(mixed $subject): bool
    {
        return $subject->status !== EvolutionStatus::Proposed;
    }

    public function describe(mixed $subject): DashboardTask
    {
        return new DashboardTask(
            title: 'Approve or dismiss the nickname evolution',
            reason: "{$subject->from->nickname} to {$subject->to->nickname}: {$subject->reason->label()} in {$subject->season->year}",
            dueOn: CarbonImmutable::parse($subject->created_at)->addDays(self::DAYS)->startOfDay(),
            url: NicknameEvolutionResource::getUrl('index', ['filters' => ['status' => ['value' => EvolutionStatus::Proposed->value]]]),
        );
    }
}
