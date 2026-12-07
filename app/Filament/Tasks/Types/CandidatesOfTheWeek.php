<?php

namespace App\Filament\Tasks\Types;

use App\Achievements\ThisWeekInOofHistory;
use App\Enums\MomentCandidateStatus;
use App\Filament\Pages\ThisWeek;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * This week in OOF history is picked from the candidates of a calendar
 * week: those of this week and the coming one should be reviewed (accepted
 * or rejected) on the This week page. Due on the week's Monday, done when
 * no new candidate of the week is left.
 *
 * @extends TaskType<CarbonImmutable>
 */
class CandidatesOfTheWeek extends TaskType
{
    public function __construct(private ThisWeekInOofHistory $history) {}

    public function key(): string
    {
        return 'week_review';
    }

    public function subjects(CarbonImmutable $now): Collection
    {
        $monday = ThisWeekInOofHistory::weekAround($now)[0];

        return collect([$monday, $monday->addWeek()])->keyBy(fn (CarbonImmutable $week): string => 'week:'.$week->format('m-d'));
    }

    public function isDue(mixed $subject, CarbonImmutable $now): bool
    {
        return $subject->lte($now->startOfDay()->addDays(7)) && $subject->addDays(6)->gte($now->startOfDay());
    }

    public function isDone(mixed $subject): bool
    {
        return $this->unreviewed($subject) === 0;
    }

    private function unreviewed(CarbonImmutable $monday): int
    {
        return $this->history->candidatesQuery($monday, $monday->addDays(6))->where('status', MomentCandidateStatus::New)->count();
    }

    public function describe(mixed $subject): DashboardTask
    {
        $count = $this->unreviewed($subject);

        return new DashboardTask(
            title: 'Review the candidates of the week',
            reason: "{$subject->format('j M')} to {$subject->addDays(6)->format('j M')}: {$count} ".str('candidate')->plural($count).' not reviewed',
            dueOn: $subject,
            url: ThisWeek::getUrl(['week' => $subject->toDateString()]),
        );
    }
}
