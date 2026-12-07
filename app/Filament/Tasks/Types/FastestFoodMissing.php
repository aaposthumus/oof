<?php

namespace App\Filament\Tasks\Types;

use App\Enums\AchievementShelf;
use App\Enums\AwardStatus;
use App\Filament\Resources\Seasons\SeasonResource;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskType;
use App\Models\Achievement;
use App\Models\Season;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Fastest Food comes from the official DHL Fastest Pit Stop Award and is
 * entered by hand on the season page: due for every season of the Oofies
 * once its last race is over, a week after it; done when the season has a
 * Fastest Food award that is not suppressed.
 *
 * @extends TaskType<Season>
 */
class FastestFoodMissing extends TaskType
{
    public function key(): string
    {
        return 'fastest_food';
    }

    public function subjects(CarbonImmutable $now): Collection
    {
        if (! Achievement::query()->where('key', 'fastest_food')->where('is_enabled', true)->exists()) {
            return collect();
        }

        return Season::query()
            ->where('year', '>=', AchievementShelf::Oofies->firstSeason())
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
        return $subject->seasonAwards()
            ->whereHas('achievement', fn (Builder $achievement) => $achievement->where('key', 'fastest_food'))
            ->where('status', '!=', AwardStatus::Suppressed)
            ->exists();
    }

    public function describe(mixed $subject): DashboardTask
    {
        $lastRace = CarbonImmutable::parse($subject->rounds_max_date);

        return new DashboardTask(
            title: 'Award Fastest Food',
            reason: "{$subject->year}: season over on {$lastRace->format('j M')}, no Fastest Food award (DHL Fastest Pit Stop Award)",
            dueOn: $lastRace->addDays(7),
            url: SeasonResource::getUrl('view', ['record' => $subject]),
        );
    }
}
