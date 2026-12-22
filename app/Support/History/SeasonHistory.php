<?php

namespace App\Support\History;

use App\Enums\AchievementShelf;
use App\Models\AchievementAward;
use App\Models\Season;
use App\Support\Cast\CastSeason;
use App\Support\Leaderboard\Leaderboard;
use App\Support\Oofies\OofiesSeason;
use App\Support\Oofies\OofieWinner;
use App\Support\Races\RaceCalendar;
use App\Support\Races\StampLocks;
use App\Support\StampBook\StampBook;
use Illuminate\Support\Collection;

/**
 * The History page: one row per season the site serves, the current one
 * first, down to 2023. A row shows the season's OOFscore Champion and the
 * winners of Creature of Habit and Morning Person (each a lock while
 * StampLocks locks it; none before the Oofies are out), and links to the
 * season's pages that have something to show: Races once it has rounds;
 * Cast, Leaderboard and Stamp Book once it has a line-up; the Oofies
 * once they are out.
 */
class SeasonHistory
{
    /**
     * The Oofies a row shows, in order.
     */
    public const array OOFIES = [OofiesSeason::CHAMPION, 'creature_of_habit', 'morning_person'];

    /**
     * @return Collection<int, array{year: int, oofies: Collection<int, array{key: string, name: string, locked: bool, winners: Collection<int, OofieWinner>}>, links: list<array{label: string, url: string}>}>
     */
    public static function rows(StampLocks $locks): Collection
    {
        $years = array_reverse(RaceCalendar::years());
        $seasons = Season::query()
            ->whereIn('year', $years)
            ->withExists(['rounds', 'seasonDrivers'])
            ->get()
            ->keyBy('year');

        $awards = AchievementAward::query()
            ->publishable()
            ->whereIn('season_id', $seasons->pluck('id'))
            ->where('shelf', AchievementShelf::Oofies)
            ->with(['achievement', 'season', 'driver.nicknames', 'driverEntry', 'seasonTeam', 'team'])
            ->orderBy('id')
            ->get()
            ->groupBy(fn (AchievementAward $award): int => $award->season->year);

        return collect($years)->map(fn (int $year): array => [
            'year' => $year,
            'oofies' => self::oofies($awards->get($year, collect()), $year, $locks),
            'links' => self::links($seasons->get($year), $year, $awards->has($year)),
        ]);
    }

    /**
     * @param  Collection<int, AchievementAward>  $awards  The season's publishable Oofies
     * @return Collection<int, array{key: string, name: string, locked: bool, winners: Collection<int, OofieWinner>}>
     */
    private static function oofies(Collection $awards, int $year, StampLocks $locks): Collection
    {
        $byKey = $awards->groupBy(fn (AchievementAward $award): string => $award->achievement->key);

        return collect(self::OOFIES)
            ->filter(fn (string $key): bool => $byKey->has($key))
            ->map(function (string $key) use ($byKey, $year, $locks): array {
                $won = $byKey->get($key);
                $achievement = $won->first()->achievement;

                return [
                    'key' => $key,
                    'name' => $achievement->name,
                    'locked' => $locks->isLocked($achievement->id, $year),
                    'winners' => $won->map(fn (AchievementAward $award): OofieWinner => OofieWinner::of($award, $year))->values(),
                ];
            })
            ->values();
    }

    /**
     * @return list<array{label: string, url: string}>
     */
    private static function links(?Season $season, int $year, bool $hasOofies): array
    {
        $hasRounds = (bool) $season?->rounds_exists;
        $hasLineup = (bool) $season?->season_drivers_exists;

        return array_values(array_filter([
            $hasRounds ? ['label' => 'Races', 'url' => RaceCalendar::seasonUrl($year)] : null,
            $hasLineup ? ['label' => 'Cast', 'url' => CastSeason::url($year)] : null,
            $hasLineup ? ['label' => 'Leaderboard', 'url' => Leaderboard::url($year)] : null,
            $hasLineup ? ['label' => 'Stamp Book', 'url' => StampBook::url($year)] : null,
            $hasOofies ? ['label' => 'The Oofies', 'url' => OofiesSeason::url($year)] : null,
        ]));
    }
}
