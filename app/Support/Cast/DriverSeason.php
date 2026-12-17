<?php

namespace App\Support\Cast;

use App\Enums\WeekendState;
use App\Models\AchievementAward;
use App\Models\Driver;
use App\Models\DriverEntry;
use App\Models\Round;
use App\Support\Races\RaceCalendar;
use App\Support\Races\StampLocks;
use App\Support\Races\StampView;
use App\Support\Races\Weekend;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Everything the driver page shows of one season: his stamps (for the
 * trophy cabinet and the overlays), the season timeline and the round the
 * cards are "after".
 */
class DriverSeason
{
    /**
     * @param  Collection<int, DriverStamp>  $stamps  Keyed by achievement id
     * @param  Collection<int, array{round: Round, weekend: Weekend, raced: bool, stamps: Collection<int, array{award: AchievementAward, stamp: DriverStamp}>}>  $rows
     * @param  Collection<int, Weekend>  $toCome
     */
    public function __construct(
        public readonly Collection $stamps,
        public readonly Collection $rows,
        public readonly Collection $toCome,
        public readonly ?Round $latestWeekend,
    ) {}

    public static function build(Driver $driver, LineupEntry $entry, StampLocks $locks, StampView $stampView, CarbonImmutable $now): self
    {
        $season = $entry->seasonTeam->season;
        $year = $season->year;
        $weekends = app(RaceCalendar::class)->rounds($season)->map(fn (Round $round): Weekend => new Weekend($round));
        $started = $weekends->filter(fn (Weekend $weekend): bool => $weekend->state($now) !== WeekendState::Upcoming)->values();
        $latestWeekend = $started->last()?->round;

        $awards = AchievementAward::query()
            ->publishable()
            ->where('season_id', $season->id)
            ->where('driver_id', $driver->id)
            ->with(['achievement', 'round', 'raceSession', 'season'])
            ->orderBy('occurred_on')
            ->orderBy('id')
            ->get();

        $stamps = $awards
            ->groupBy('achievement_id')
            ->map(fn (Collection $group): DriverStamp => new DriverStamp(
                $group->first()->achievement,
                $group->values(),
                $stampView->of($group->first(), $locks->isLocked($group->first()->achievement_id, $year)),
                $latestWeekend !== null && $group->contains(fn (AchievementAward $award): bool => $award->round_id === $latestWeekend->id),
            ));

        $racedRounds = DriverEntry::query()
            ->where('driver_id', $driver->id)
            ->whereHas('raceSession', fn ($query) => $query->whereIn('round_id', $weekends->map(fn (Weekend $weekend): int => $weekend->round->id)))
            ->with('raceSession:id,round_id')
            ->get()
            ->map(fn (DriverEntry $driverEntry): int => $driverEntry->raceSession->round_id)
            ->unique()
            ->flip();

        $rows = $started->map(fn (Weekend $weekend): array => [
            'round' => $weekend->round,
            'weekend' => $weekend,
            'raced' => $racedRounds->has($weekend->round->id) || $awards->contains('round_id', $weekend->round->id),
            'stamps' => $awards
                ->where('round_id', $weekend->round->id)
                ->sortBy(fn (AchievementAward $award): string => str_pad((string) ($award->raceSession?->type->weekendOrder() ?? 9), 2, '0', STR_PAD_LEFT).'#'.str_pad((string) $award->id, 10, '0', STR_PAD_LEFT))
                ->map(fn (AchievementAward $award): array => ['award' => $award, 'stamp' => $stamps[$award->achievement_id]])
                ->values(),
        ]);

        return new self(
            $stamps,
            $rows->values(),
            $weekends->filter(fn (Weekend $weekend): bool => $weekend->state($now) === WeekendState::Upcoming)->values(),
            $latestWeekend,
        );
    }
}
