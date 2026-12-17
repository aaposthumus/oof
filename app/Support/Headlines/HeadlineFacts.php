<?php

namespace App\Support\Headlines;

use App\Achievements\Rules\Sensitivity;
use App\Enums\AwardStatus;
use App\Enums\HeadlineKind;
use App\Enums\SessionType;
use App\Enums\WeekendGroup;
use App\Enums\WeekendState;
use App\Models\AchievementAward;
use App\Models\OofscoreStanding;
use App\Models\RaceSession;
use App\Models\Round;
use App\Support\Races\Earner;
use App\Support\Races\RoundStamps;
use App\Support\Races\StampEarning;
use App\Support\Races\StampLocks;
use App\Support\Races\StampOfTheWeekend;
use App\Support\Races\StampTile;
use App\Support\Races\StampView;
use App\Support\Races\TrackTime;
use App\Support\Races\Weekend;
use App\Support\Races\WeekendLeaderboard;
use App\Support\StampBook\StampBook;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The facts a headline is written from, from our own engine data only, as
 * the pages show it: publishable stamps, earners by nickname, unrevealed
 * drivers left out entirely, stamps still locked this season left out.
 *
 * Outcome: the weekend's stamps (name, tier, side, sessions, earners), which
 * of them are the season's first, the stamp of the weekend, the OOFscore
 * leader, top five and biggest gains. Preview: round, circuit, dates, the
 * standings going in and how many stamps are unlocked so far this season;
 * no stamp names at all, since none has been earned at that round yet.
 */
class HeadlineFacts
{
    public const int STANDINGS_SHOWN = 5;

    public function __construct(
        private readonly StampLocks $locks,
        private readonly StampOfTheWeekend $picker,
        private readonly WeekendLeaderboard $weekendLeaderboard,
        private readonly StampView $stampView,
    ) {}

    /**
     * Whether the engine flags the round as sensitive: no joke, no headline.
     */
    public static function isSensitive(Round $round): bool
    {
        return Sensitivity::forRound($round->id)['sensitive'];
    }

    /**
     * Whether the outcome can be written: the race is over, the engine has
     * checked the race and no award of the round still waits.
     */
    public static function outcomeIsReady(Round $round, CarbonImmutable $now): bool
    {
        $race = $round->raceSessions->first(fn (RaceSession $session): bool => $session->type === SessionType::Race);

        return (new Weekend($round))->state($now) === WeekendState::Finished
            && $race?->achievements_checked_at !== null
            && ! AchievementAward::query()->where('round_id', $round->id)->where('status', AwardStatus::Pending)->exists();
    }

    /**
     * Changes when the round's awards or its standings change, for example
     * after a stewards' decision; not when a stamp unlocks.
     */
    public static function fingerprint(Round $round): string
    {
        $awards = AchievementAward::query()
            ->where('round_id', $round->id)
            ->whereIn('status', [AwardStatus::Final, AwardStatus::Pending])
            ->orderBy('achievement_id')->orderBy('driver_id')->orderBy('team_id')->orderBy('race_session_id')
            ->get(['achievement_id', 'recipient_type', 'driver_id', 'team_id', 'race_session_id', 'status', 'is_sensitive'])
            ->map(fn (AchievementAward $award): array => [$award->achievement_id, $award->recipient_type?->value, $award->driver_id, $award->team_id, $award->race_session_id, $award->status->value, $award->is_sensitive]);
        $standings = OofscoreStanding::query()->where('round_id', $round->id)->orderBy('driver_id')->get(['driver_id', 'points'])
            ->map(fn (OofscoreStanding $standing): array => [$standing->driver_id, $standing->points]);

        return hash('sha256', json_encode([$awards, $standings]));
    }

    public function outcome(Round $round): HeadlineInput
    {
        $round->loadMissing(['season', 'circuit', 'raceSessions']);
        $seasonAwards = RoundStamps::seasonAwards($round->season);
        $stamps = RoundStamps::forRound($round, $seasonAwards, $this->locks);
        $earlier = $seasonAwards
            ->filter(fn (AchievementAward $award): bool => $award->round->round_number < $round->round_number)
            ->pluck('achievement_id')
            ->flip();

        $names = [];
        $allowed = [];
        $tiles = $stamps->weekendTiles()
            ->reject(fn (StampTile $tile): bool => $tile->locked)
            ->map(function (StampTile $tile) use (&$names, &$allowed, $earlier): ?array {
                $earners = $tile->earners()->reject(fn (array $row): bool => $row['earner']->hidden)->values();

                if ($earners->isEmpty()) {
                    return null;
                }

                $allowed[$tile->achievement->id] = $tile->achievement->name;
                array_push($names, ...$earners->map(fn (array $row): string => $row['earner']->label)->all());

                return [
                    'name' => $tile->achievement->name,
                    'tier' => $tile->tier()?->value,
                    'side' => $tile->achievement->shelf->value,
                    'sessions' => $tile->earnings->map(fn (StampEarning $earning): string => WeekendGroup::of($earning->award->raceSession->type)->value)->unique()->values()->all(),
                    'times_earned' => $earners->sum('times'),
                    'earners' => $earners->map(fn (array $row): array => ['nickname' => $row['earner']->label, 'times' => $row['times']])->all(),
                    'first_time_this_season' => ! $earlier->has($tile->achievement->id),
                ];
            })
            ->filter()
            ->values();

        $sotw = $this->picker->pick($round, $seasonAwards);
        $sotwEarner = $sotw === null ? null : Earner::of($sotw);
        $stampOfTheWeekend = $sotw !== null && isset($allowed[$sotw->achievement_id]) && ! $sotwEarner->hidden
            ? ['name' => $sotw->achievement->name, 'earner' => $sotwEarner->label]
            : null;

        $standings = $this->standings($round, $round->season->year);
        $gains = $this->weekendLeaderboard->top($round, $stamps->awards)
            ->reject(fn (array $row): bool => $row['earner']->hidden)
            ->map(fn (array $row): array => ['nickname' => $row['earner']->label, 'gained' => $row['points']])
            ->values();
        array_push($names, ...$standings->pluck('nickname')->all(), ...$gains->pluck('nickname')->all());

        $facts = [
            'kind' => 'outcome: the race weekend is over',
            'round' => $this->roundFacts($round),
            'stamps_this_weekend' => $tiles->sum('times_earned'),
            'drivers_with_stamps' => $tiles->flatMap(fn (array $tile): array => array_column($tile['earners'], 'nickname'))->unique()->count(),
            'stamps' => $tiles->all(),
            'stamp_of_the_weekend' => $stampOfTheWeekend,
            'oofscore' => [
                'leader' => $standings->first(),
                'top_five' => $standings->all(),
                'biggest_gains_this_weekend' => $gains->all(),
            ],
        ];

        return new HeadlineInput(HeadlineKind::Outcome, $round, $facts, $this->unique($names), $allowed, $this->places($round), self::fingerprint($round));
    }

    public function preview(Round $round): HeadlineInput
    {
        $round->loadMissing(['season', 'circuit', 'raceSessions']);
        $goingIn = $this->standingsRound($round, $round->round_number);
        $standings = $this->standings($goingIn, $round->season->year);
        $book = StampBook::for($round->season->year, $round->season, $this->locks, $this->stampView);

        $facts = [
            'kind' => 'preview: the race weekend is still to come, no stamps earned there yet',
            'round' => $this->roundFacts($round),
            'standings_going_in' => [
                'after_round' => $standings->isEmpty() ? null : $goingIn->round_number,
                'leader' => $standings->first(),
                'top_five' => $standings->all(),
            ],
            'stamps_unlocked_this_season' => ['unlocked' => $book->unlocked(), 'of' => $book->total()],
        ];

        return new HeadlineInput(HeadlineKind::Preview, $round, $facts, $this->unique($standings->pluck('nickname')->all()), [], $this->places($round));
    }

    /**
     * @return array<string, mixed>
     */
    private function roundFacts(Round $round): array
    {
        $weekend = new Weekend($round);

        return array_filter([
            'season' => $round->season->year,
            'round' => $round->round_number,
            'name' => $round->name,
            'place' => TrackTime::place($round),
            'circuit' => $round->circuit?->name,
            'locality' => $round->circuit?->locality,
            'country' => $round->circuit?->country,
            'dates' => $weekend->dateRange(),
            'sprint_weekend' => in_array(WeekendGroup::Sprint, $weekend->groups(), true),
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * The OOFscore top five after the round, revealed drivers only; empty
     * without a round or without standings for it.
     *
     * @return Collection<int, array{position: int|null, nickname: string, points: int}>
     */
    private function standings(?Round $standingsRound, int $year): Collection
    {
        if ($standingsRound === null) {
            return collect();
        }

        return OofscoreStanding::query()
            ->where('round_id', $standingsRound->id)
            ->with('driver.nicknames')
            ->orderByRaw('position is null')->orderBy('position')->orderByDesc('points')
            ->get()
            ->map(fn (OofscoreStanding $standing): array => [
                'standing' => $standing,
                'earner' => Earner::driver($standing->driver, null, Earner::NEUTRAL_COLOUR, $standingsRound->date, $year),
            ])
            ->reject(fn (array $row): bool => $row['earner']->hidden)
            ->take(self::STANDINGS_SHOWN)
            ->map(fn (array $row): array => ['position' => $row['standing']->position, 'nickname' => $row['earner']->label, 'points' => $row['standing']->points])
            ->values();
    }

    /**
     * The latest round of the season before this one that has standings.
     */
    private function standingsRound(Round $round, int $beforeRoundNumber): ?Round
    {
        return Round::query()
            ->where('season_id', $round->season_id)
            ->where('round_number', '<', $beforeRoundNumber)
            ->whereIn('id', OofscoreStanding::query()->select('round_id'))
            ->orderByDesc('round_number')
            ->first();
    }

    /**
     * @return list<string>
     */
    private function places(Round $round): array
    {
        return $this->unique(array_filter([TrackTime::place($round), $round->name, $round->circuit?->name, $round->circuit?->locality, $round->circuit?->country]));
    }

    /**
     * @param  array<int, string>  $values
     * @return list<string>
     */
    private function unique(array $values): array
    {
        return array_values(array_unique(array_filter($values, fn (?string $value): bool => filled($value))));
    }
}
