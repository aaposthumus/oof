<?php

namespace App\Filament\Tasks\Types;

use App\Enums\AchievementShelf;
use App\Filament\Resources\Seasons\SeasonResource;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskType;
use App\Models\Season;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * A finished season is closed by hand with oof:oofscore:close, which
 * fetches late pit stop times once more and freezes the OOFscore. Due for
 * every season of the OOF shelf two weeks after its last race (OpenF1 fills
 * in the stop times of Table for One and Fine Dining late; Slow Food reads
 * Jolpica's pit lane times and does not wait for them), done once closed.
 *
 * @extends TaskType<Season>
 */
class SeasonToClose extends TaskType
{
    public const DAYS_AFTER_LAST_RACE = 14;

    public function key(): string
    {
        return 'close_season';
    }

    public function subjects(CarbonImmutable $now): Collection
    {
        return Season::query()
            ->where('year', '>=', AchievementShelf::Oof->firstSeason())
            ->withMax('rounds', 'date')
            ->orderBy('year')
            ->get()
            ->keyBy(fn (Season $season): string => "season:{$season->year}");
    }

    public function isDue(mixed $subject, CarbonImmutable $now): bool
    {
        return $subject->rounds_max_date !== null && CarbonImmutable::parse($subject->rounds_max_date)->lt($now->startOfDay());
    }

    public function isDone(mixed $subject): bool
    {
        return $subject->isClosed();
    }

    public function describe(mixed $subject): DashboardTask
    {
        $lastRace = CarbonImmutable::parse($subject->rounds_max_date);

        return new DashboardTask(
            title: "Close the {$subject->year} season",
            reason: "{$subject->year}: season over on {$lastRace->format('j M Y')}, OOFscore not closed yet",
            dueOn: $lastRace->addDays(self::DAYS_AFTER_LAST_RACE),
            url: SeasonResource::getUrl('view', ['record' => $subject]),
            command: "php artisan oof:oofscore:close {$subject->year}",
        );
    }
}
