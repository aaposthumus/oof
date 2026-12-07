<?php

namespace App\Filament\Tasks;

use App\Enums\TaskUrgency;
use App\Models\DashboardTaskDismissal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Every manual step that is open now, from all task types in Tasks/Types:
 * overdue first, then due this week, then later, each by due date.
 */
class TaskList
{
    /**
     * @var array<string, TaskType<mixed>>|null
     */
    private ?array $types = null;

    /**
     * Open tasks; with $hidden, only those snoozed or dismissed instead.
     *
     * @return Collection<int, DashboardTask>
     */
    public function tasks(CarbonImmutable $now, bool $hidden = false): Collection
    {
        $today = $now->startOfDay();

        return collect($this->types())
            ->flatMap(fn (TaskType $type): Collection => $type->tasks($now))
            ->filter(fn (DashboardTask $task): bool => ($task->dismissal?->hides($today) ?? false) === $hidden)
            ->sortBy([
                fn (DashboardTask $a, DashboardTask $b): int => TaskUrgency::of($a->dueOn, $today)->order() <=> TaskUrgency::of($b->dueOn, $today)->order(),
                fn (DashboardTask $a, DashboardTask $b): int => $a->dueOn <=> $b->dueOn,
                fn (DashboardTask $a, DashboardTask $b): int => $a->reason <=> $b->reason,
            ])
            ->values();
    }

    /**
     * @return TaskType<mixed>
     */
    public function type(string $key): TaskType
    {
        return $this->types()[$key] ?? throw new InvalidArgumentException("There is no task type {$key}.");
    }

    /**
     * Snooze a task until a day, or dismiss it for good (without a day) with a reason.
     *
     * @throws InvalidArgumentException When its type does not allow it
     */
    public function hide(string $type, string $subjectKey, ?CarbonImmutable $until, ?string $reason, ?int $userId): DashboardTaskDismissal
    {
        $taskType = $this->type($type);

        if ($until === null ? ! $taskType->canDismiss() : ! $taskType->canSnooze()) {
            throw new InvalidArgumentException('This task cannot be '.($until === null ? 'dismissed.' : 'snoozed.'));
        }

        return DashboardTaskDismissal::query()->updateOrCreate(
            ['task_type' => $type, 'subject_key' => $subjectKey],
            ['snoozed_until' => $until?->toDateString(), 'reason' => $reason, 'user_id' => $userId],
        );
    }

    /**
     * Bring a snoozed or dismissed task back.
     */
    public function restore(string $type, string $subjectKey): void
    {
        DashboardTaskDismissal::query()->where('task_type', $type)->where('subject_key', $subjectKey)->delete();
    }

    /**
     * Every task type, by key.
     *
     * @return array<string, TaskType<mixed>>
     */
    public function types(): array
    {
        return $this->types ??= collect(glob(app_path('Filament/Tasks/Types/*.php')) ?: [])
            ->map(fn (string $path): string => __NAMESPACE__.'\\Types\\'.basename($path, '.php'))
            ->filter(fn (string $class): bool => is_subclass_of($class, TaskType::class))
            ->map(fn (string $class): TaskType => app($class))
            ->keyBy(fn (TaskType $type): string => $type->key())
            ->all();
    }
}
