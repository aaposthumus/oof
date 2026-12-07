<?php

namespace App\Filament\Tasks\Types;

use App\Enums\AwardStatus;
use App\Filament\Resources\AchievementAwards\AchievementAwardResource;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskType;
use App\Models\AchievementAward;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Awards the engine holds for a person (heavy crash, open investigation,
 * low confidence and so on), per weekend or season: due once the oldest has
 * waited 24 hours, done when none of them is pending any more.
 *
 * @extends TaskType<array{label: string, awards: Collection<int, AchievementAward>}>
 */
class PendingAwards extends TaskType
{
    public const HOURS = 24;

    public function key(): string
    {
        return 'pending_awards';
    }

    public function subjects(CarbonImmutable $now): Collection
    {
        return AchievementAward::query()
            ->where('status', AwardStatus::Pending)
            ->with(['round.season', 'season'])
            ->orderBy('created_at')
            ->get()
            ->groupBy(fn (AchievementAward $award): string => $award->round_id !== null ? "round:{$award->round_id}" : "season:{$award->season_id}")
            ->map(fn (Collection $awards): array => [
                'label' => $awards->first()->round !== null ? self::roundLabel($awards->first()->round) : "{$awards->first()->season->year} season",
                'awards' => $awards,
            ]);
    }

    public function isDue(mixed $subject, CarbonImmutable $now): bool
    {
        return $subject['awards']->min('created_at')->lte($now->subHours(self::HOURS));
    }

    public function isDone(mixed $subject): bool
    {
        return AchievementAward::query()->whereKey($subject['awards']->modelKeys())->where('status', AwardStatus::Pending)->doesntExist();
    }

    public function describe(mixed $subject): DashboardTask
    {
        $oldest = CarbonImmutable::parse($subject['awards']->min('created_at'));
        $reasons = $subject['awards']->map(fn (AchievementAward $award): ?string => $award->review_reason?->label())->filter()->unique()->implode(', ');
        $count = $subject['awards']->count();

        return new DashboardTask(
            title: 'Review pending awards',
            reason: "{$subject['label']}: {$count} pending ".str('award')->plural($count).($reasons === '' ? '' : " ({$reasons})").", oldest from {$oldest->format('j M H:i')}",
            dueOn: $oldest->addHours(self::HOURS)->startOfDay(),
            url: AchievementAwardResource::getUrl('index'),
        );
    }
}
