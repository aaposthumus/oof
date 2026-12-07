<?php

namespace App\Filament\Tasks\Types;

use App\Enums\OpenF1MatchStatus;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskType;
use App\Models\OpenF1Meeting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * An OpenF1 meeting that matches none of our rounds, or more than one,
 * brings no session data until a person fixes the match (usually a circuit
 * mapping). There is no admin page: oof:status lists them. Due on the
 * meeting's first day.
 *
 * @extends TaskType<OpenF1Meeting>
 */
class UnmatchedOpenF1Meetings extends TaskType
{
    private const OPEN = [OpenF1MatchStatus::Unmatched, OpenF1MatchStatus::Conflict];

    public function key(): string
    {
        return 'openf1_match';
    }

    public function subjects(CarbonImmutable $now): Collection
    {
        return OpenF1Meeting::query()
            ->whereIn('match_status', self::OPEN)
            ->orderBy('date_start')
            ->get()
            ->keyBy(fn (OpenF1Meeting $meeting): string => "meeting:{$meeting->meeting_key}");
    }

    public function isDue(mixed $subject, CarbonImmutable $now): bool
    {
        return true;
    }

    public function isDone(mixed $subject): bool
    {
        return ! in_array($subject->match_status, self::OPEN, true);
    }

    public function describe(mixed $subject): DashboardTask
    {
        return new DashboardTask(
            title: 'Fix the OpenF1 meeting match',
            reason: "{$subject->year} {$subject->name}: {$subject->match_status->value}".($subject->match_note ? " ({$subject->match_note})" : ''),
            dueOn: CarbonImmutable::parse($subject->date_start)->startOfDay(),
            command: 'php artisan oof:status',
        );
    }

    public function canDismiss(): bool
    {
        return true;
    }
}
