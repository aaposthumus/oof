<?php

namespace App\Support\Races;

use App\Models\AchievementAward;
use App\Models\DriverEntry;
use App\Models\OofscoreStanding;
use App\Models\Round;
use Illuminate\Support\Collection;

/**
 * The drivers who gained the most OOFscore in a round: their standing after
 * the round minus their standing after the season's previous round with
 * standings, as on the season leaderboard.
 */
class WeekendLeaderboard
{
    public const int SIZE = 5;

    /**
     * @param  Collection<int, AchievementAward>  $roundAwards  The round's publishable awards, for each driver's team and number
     * @return Collection<int, array{earner: Earner, points: float}>
     */
    public function top(Round $round, Collection $roundAwards): Collection
    {
        $after = OofscoreStanding::query()->where('round_id', $round->id)->with('driver.nicknames')->get();

        if ($after->isEmpty()) {
            return collect();
        }

        $previousRoundId = OofscoreStanding::query()
            ->where('oofscore_standings.season_id', $round->season_id)
            ->join('rounds', 'rounds.id', '=', 'oofscore_standings.round_id')
            ->where('rounds.round_number', '<', $round->round_number)
            ->orderByDesc('rounds.round_number')
            ->value('oofscore_standings.round_id');

        $before = $previousRoundId === null
            ? collect()
            : OofscoreStanding::query()->where('round_id', $previousRoundId)->pluck('points', 'driver_id');

        $entries = DriverEntry::query()
            ->whereIn('race_session_id', $round->raceSessions()->select('id'))
            ->whereIn('driver_id', $after->pluck('driver_id'))
            ->with('seasonTeam')
            ->get()
            ->keyBy('driver_id');

        return $after
            ->map(function (OofscoreStanding $standing) use ($before, $roundAwards, $round, $entries): array {
                $award = $roundAwards->first(fn (AchievementAward $award): bool => $award->driver_id === $standing->driver_id);
                $entry = $entries->get($standing->driver_id);
                $earner = $award !== null
                    ? Earner::of($award)
                    : new Earner(
                        'driver:'.$standing->driver_id,
                        PublicNickname::for($standing->driver, $round->date),
                        $entry?->car_number ?? $standing->driver->permanent_number,
                        $entry?->seasonTeam?->pageColour()['colour'] ?? Earner::NEUTRAL_COLOUR,
                        Artwork::driverHeadshot($standing->driver),
                    );

                return ['earner' => $earner, 'points' => round((float) $standing->points - (float) ($before[$standing->driver_id] ?? 0), 2)];
            })
            ->filter(fn (array $row): bool => $row['points'] > 0)
            ->sortByDesc('points')
            ->take(self::SIZE)
            ->values();
    }
}
