<?php

namespace App\Filament\Tasks;

use App\Models\DashboardTaskDismissal;
use App\Models\Round;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * One kind of manual step, worked out from the data: the subjects it may
 * apply to, whether it is due for one of them, and whether it is done. The
 * dashboard shows a task for every subject that is due and not done, unless
 * a person snoozed or dismissed it. Every class in Tasks/Types is found on
 * its own: a new manual step needs only its class.
 *
 * @template TSubject
 */
abstract class TaskType
{
    /**
     * Stored with snoozes and dismissals; never change it once used.
     */
    abstract public function key(): string;

    /**
     * Subjects that may need the task, keyed by a stable subject key such as "round:12".
     *
     * @return Collection<string, TSubject>
     */
    abstract public function subjects(CarbonImmutable $now): Collection;

    /**
     * @param  TSubject  $subject
     */
    abstract public function isDue(mixed $subject, CarbonImmutable $now): bool;

    /**
     * @param  TSubject  $subject
     */
    abstract public function isDone(mixed $subject): bool;

    /**
     * What to do, why, by when and where.
     *
     * @param  TSubject  $subject
     */
    abstract public function describe(mixed $subject): DashboardTask;

    /**
     * Whether a person may hide it until a later day.
     */
    public function canSnooze(): bool
    {
        return true;
    }

    /**
     * Whether a person may close it for good with a reason, as a decision.
     */
    public function canDismiss(): bool
    {
        return false;
    }

    /**
     * Its tasks that are due and not done, with any snooze or dismissal attached.
     *
     * @return Collection<int, DashboardTask>
     */
    public function tasks(CarbonImmutable $now): Collection
    {
        $subjects = $this->subjects($now)->filter(fn (mixed $subject): bool => $this->isDue($subject, $now) && ! $this->isDone($subject));

        $dismissals = $subjects->isEmpty() ? collect() : DashboardTaskDismissal::query()
            ->where('task_type', $this->key())
            ->whereIn('subject_key', $subjects->keys()->map(fn (int|string $key): string => (string) $key))
            ->get()
            ->keyBy('subject_key');

        return $subjects->map(fn (mixed $subject, int|string $subjectKey): DashboardTask => $this->describe($subject)->of($this->key(), (string) $subjectKey, $dismissals->get((string) $subjectKey)))->values();
    }

    /**
     * "2026 Abu Dhabi GP"; the season must be loaded.
     */
    protected static function roundLabel(Round $round): string
    {
        return $round->season->year.' '.str_replace('Grand Prix', 'GP', $round->name);
    }
}
