<?php

namespace App\Filament\Tasks\Types;

use App\Filament\Resources\AchievementAwards\AchievementAwardResource;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskType;
use App\Models\AchievementAward;
use App\Models\RaceControlMessage;
use App\Models\RaceSession;
use App\Models\Round;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Built Different is only ever awarded by hand, once the driver is known to
 * be OK. A weekend (from dashboard_tasks.weekends_from) with a red flag or
 * the medical car in any session needs a decision: it is due once the race
 * day is over, two days after it, and done when the weekend has a Built
 * Different award or the task is dismissed as not needed.
 *
 * @extends TaskType<Round>
 */
class BuiltDifferentDecision extends TaskType
{
    public function key(): string
    {
        return 'built_different';
    }

    public function subjects(CarbonImmutable $now): Collection
    {
        return Round::query()
            ->with(['season', 'raceSessions' => fn ($sessions) => $sessions->whereHas('raceControlMessages', self::signal(...))->orderBy('id')->with(['raceControlMessages' => self::signal(...)])])
            ->whereDate('date', '>=', config('dashboard_tasks.weekends_from'))
            ->whereDate('date', '<=', $now->toDateString())
            ->whereHas('raceSessions.raceControlMessages', self::signal(...))
            ->orderBy('date')
            ->get()
            ->keyBy(fn (Round $round): string => "round:{$round->id}");
    }

    /**
     * Race control messages of a red flag or the medical car.
     *
     * @param  Builder<RaceControlMessage>|HasMany<RaceControlMessage, RaceSession>  $messages
     */
    private static function signal(Builder|HasMany $messages): void
    {
        $messages->where(fn (Builder $query) => $query->where('message', 'like', 'RED FLAG%')->orWhere('message', 'like', '%MEDICAL CAR%'));
    }

    public function isDue(mixed $subject, CarbonImmutable $now): bool
    {
        return $subject->date->lt($now->startOfDay()) && $subject->raceSessions->isNotEmpty();
    }

    public function isDone(mixed $subject): bool
    {
        return AchievementAward::query()
            ->where('round_id', $subject->id)
            ->whereHas('achievement', fn (Builder $achievement) => $achievement->where('key', 'built_different'))
            ->exists();
    }

    public function describe(mixed $subject): DashboardTask
    {
        $signals = $subject->raceSessions
            ->map(fn (RaceSession $session): string => $session->raceControlMessages
                ->map(fn (RaceControlMessage $message): string => str_starts_with($message->message, 'RED FLAG') ? 'red flag' : 'medical car')
                ->unique()
                ->implode(' and ').' in '.$session->type->label())
            ->implode(', ');

        return new DashboardTask(
            title: 'Decide on Built Different',
            reason: self::roundLabel($subject).": {$signals}, no Built Different decision yet",
            dueOn: CarbonImmutable::parse($subject->date)->addDays(2),
            url: AchievementAwardResource::getUrl('index'),
        );
    }

    public function canDismiss(): bool
    {
        return true;
    }
}
