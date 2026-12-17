<?php

namespace App\Support\Headlines;

use App\Achievements\Rules\Sensitivity;
use App\Enums\AwardStatus;
use App\Enums\HeadlineKind;
use App\Enums\RecipientType;
use App\Enums\SessionType;
use App\Enums\WeekendGroup;
use App\Enums\WeekendState;
use App\Models\AchievementAward;
use App\Models\DriverEntry;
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
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * The facts a headline is written from, from our own engine data only, as
 * the pages show it: publishable stamps, earners by nickname, unrevealed
 * drivers left out entirely, stamps still locked this season left out.
 *
 * Outcome: the weekend's stamps (name, tier, side, sessions, earners), which
 * of them are the season's first, the stamp of the weekend, the OOFscore
 * leader, last round's leader and whether the lead changed hands, the top
 * five and biggest gains. No count of stamps or drivers. Preview: round,
 * circuit, dates, the standings going in (with the leader the round before
 * and whether the lead changed hands then) and how many stamps are
 * unlocked so far this season; no stamp names at all, since none has been
 * earned at that round yet. No real team name anywhere: a team stamp is
 * given by its drivers' nicknames, and the team's pun name if it has one.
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
                $earners = $tile->earnings
                    ->groupBy(fn (StampEarning $earning): string => $earning->earner->key)
                    ->map(fn (Collection $earnings): ?array => $this->earnerFacts($earnings->first()->award, $earnings->count()))
                    ->filter()
                    ->values();

                if ($earners->isEmpty()) {
                    return null;
                }

                $allowed[$tile->achievement->id] = $tile->achievement->name;
                array_push($names, ...$earners->flatMap(fn (array $earner): array => self::namesOf($earner))->all());

                return [
                    'name' => $tile->achievement->name,
                    'tier' => $tile->tier()?->value,
                    'side' => $tile->achievement->shelf->value,
                    'sessions' => $tile->earnings->map(fn (StampEarning $earning): string => WeekendGroup::of($earning->award->raceSession->type)->value)->unique()->values()->all(),
                    'times_earned' => $earners->sum('times'),
                    'earners' => $earners->all(),
                    'first_time_this_season' => ! $earlier->has($tile->achievement->id),
                ];
            })
            ->filter()
            ->values();

        $sotw = $this->picker->pick($round, $seasonAwards);
        $sotwEarner = $sotw !== null && isset($allowed[$sotw->achievement_id]) ? $this->earnerFacts($sotw, 1) : null;
        $stampOfTheWeekend = $sotwEarner === null ? null : ['name' => $sotw->achievement->name, ...Arr::except($sotwEarner, 'times')];

        $standings = $this->standings($round, $round->season->year);
        $lastRoundLeader = $this->standings($this->standingsRound($round, $round->round_number), $round->season->year)->first();
        $gains = $this->weekendLeaderboard->top($round, $stamps->awards)
            ->reject(fn (array $row): bool => $row['earner']->hidden)
            ->map(fn (array $row): array => ['nickname' => $row['earner']->label, 'gained' => $row['points']])
            ->values();
        array_push($names, ...$standings->pluck('nickname')->all(), ...$gains->pluck('nickname')->all(), ...array_filter([$lastRoundLeader['nickname'] ?? null]));

        $facts = [
            'kind' => 'outcome: the race weekend is over',
            'round' => $this->roundFacts($round),
            'stamps' => $tiles->all(),
            'stamp_of_the_weekend' => $stampOfTheWeekend,
            'oofscore' => [
                'leader' => $standings->first(),
                'leader_after_last_round' => $lastRoundLeader,
                'lead_changed_hands_this_weekend' => self::leadChanged($lastRoundLeader, $standings->first()),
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
        $leaderTheRoundBefore = $goingIn === null ? null : $this->standings($this->standingsRound($round, $goingIn->round_number), $round->season->year)->first();
        $book = StampBook::for($round->season->year, $round->season, $this->locks, $this->stampView);

        $facts = [
            'kind' => 'preview: the race weekend is still to come, no stamps earned there yet',
            'round' => $this->roundFacts($round),
            'standings_going_in' => [
                'after_round' => $standings->isEmpty() ? null : $goingIn->round_number,
                'leader' => $standings->first(),
                'leader_the_round_before' => $leaderTheRoundBefore,
                'lead_changed_hands_last_round' => self::leadChanged($leaderTheRoundBefore, $standings->first()),
                'top_five' => $standings->all(),
            ],
            'stamps_unlocked_this_season' => ['unlocked' => $book->unlocked(), 'of' => $book->total()],
        ];
        $names = [...$standings->pluck('nickname')->all(), ...array_filter([$leaderTheRoundBefore['nickname'] ?? null])];

        return new HeadlineInput(HeadlineKind::Preview, $round, $facts, $this->unique($names), [], $this->places($round));
    }

    /**
     * Who earned a stamp, as the facts give it: a driver by his nickname; a
     * team stamp by the nicknames of the team's drivers in that session,
     * plus the team's pun name when it has one (never a real team name);
     * the Safety Car as such. None for an unrevealed driver, or a team
     * stamp with no revealed driver.
     *
     * @return array<string, mixed>|null
     */
    private function earnerFacts(AchievementAward $award, int $times): ?array
    {
        if ($award->recipient_type === RecipientType::Team) {
            $year = $award->round->season->year;
            $drivers = DriverEntry::query()
                ->where('race_session_id', $award->race_session_id)
                ->where('season_team_id', $award->season_team_id)
                ->with('driver.nicknames')
                ->orderBy('car_number')
                ->get()
                ->map(fn (DriverEntry $entry): Earner => Earner::driver($entry->driver, $entry->car_number, Earner::NEUTRAL_COLOUR, $award->occurred_on, $year))
                ->reject(fn (Earner $earner): bool => $earner->hidden)
                ->map(fn (Earner $earner): string => $earner->label)
                ->values()
                ->all();

            if ($drivers === []) {
                return null;
            }

            return array_filter([
                'team_stamp_for_drivers' => $drivers,
                'team_pun_name' => HeadlineMentions::teamPunNames()[$award->team_id] ?? null,
                'times' => $times,
            ], fn (mixed $value): bool => $value !== null);
        }

        $earner = Earner::of($award);

        return $earner->hidden ? null : ['nickname' => $earner->label, 'times' => $times];
    }

    /**
     * The names an earner's facts allow.
     *
     * @param  array<string, mixed>  $earner
     * @return list<string>
     */
    private static function namesOf(array $earner): array
    {
        return array_values(array_filter([$earner['nickname'] ?? null, $earner['team_pun_name'] ?? null, ...($earner['team_stamp_for_drivers'] ?? [])]));
    }

    /**
     * Whether the OOFscore lead went to someone else; null when there is no
     * leader to compare with (the first round of the season).
     *
     * @param  array{nickname: string}|null  $before
     * @param  array{nickname: string}|null  $after
     */
    private static function leadChanged(?array $before, ?array $after): ?bool
    {
        return $before === null || $after === null ? null : $before['nickname'] !== $after['nickname'];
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
