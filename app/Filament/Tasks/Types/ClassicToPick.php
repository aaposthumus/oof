<?php

namespace App\Filament\Tasks\Types;

use App\Enums\ClassicStatus;
use App\Filament\Resources\ClassicRaces\ClassicRaceResource;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskType;
use App\Models\ClassicRace;
use App\Models\Round;
use App\Models\Season;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * OOF Classics is an off-season series of one historic race per post, each
 * picked by a person. In the off-season (after a season's last race, before
 * the next season's first) a picked race should be waiting for the next
 * post: due a week after the last race, done while a race is picked and not
 * used yet. Dismiss it for a winter without Classics.
 *
 * @extends TaskType<Season>
 */
class ClassicToPick extends TaskType
{
    public function key(): string
    {
        return 'classics_pick';
    }

    public function subjects(CarbonImmutable $now): Collection
    {
        $season = Season::query()
            ->whereHas('rounds', fn ($rounds) => $rounds->whereDate('date', '<', $now->toDateString()))
            ->withMax('rounds', 'date')
            ->orderByDesc('year')
            ->first();

        return $season === null ? collect() : collect(["season:{$season->year}" => $season]);
    }

    public function isDue(mixed $subject, CarbonImmutable $now): bool
    {
        $nextRound = Round::query()->whereHas('season', fn ($season) => $season->where('year', '>', $subject->year))->min('date');

        return $subject->rounds_max_date !== null
            && CarbonImmutable::parse($subject->rounds_max_date)->lt($now->startOfDay())
            && ($nextRound === null || CarbonImmutable::parse($nextRound)->gt($now->startOfDay()));
    }

    public function isDone(mixed $subject): bool
    {
        return ClassicRace::query()->where('status', ClassicStatus::Picked)->exists();
    }

    public function describe(mixed $subject): DashboardTask
    {
        $lastRace = CarbonImmutable::parse($subject->rounds_max_date);

        return new DashboardTask(
            title: 'Pick the next OOF Classic',
            reason: "Off-season after {$subject->year}: no race picked for the next Classics post",
            dueOn: $lastRace->addDays(7),
            url: ClassicRaceResource::getUrl('index'),
        );
    }

    public function canDismiss(): bool
    {
        return true;
    }
}
