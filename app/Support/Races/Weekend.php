<?php

namespace App\Support\Races;

use App\Enums\SessionType;
use App\Enums\WeekendGroup;
use App\Enums\WeekendState;
use App\Models\RaceSession;
use App\Models\Round;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * A round's weekend in time: when each session starts and ends (UTC), when
 * the lights go out for the race, and where the weekend stands now. A
 * session without a scheduled time starts at the round's race time.
 */
class Weekend
{
    public function __construct(public readonly Round $round) {}

    /**
     * The sessions in weekend order.
     *
     * @return Collection<int, RaceSession>
     */
    public function sessions(): Collection
    {
        return $this->round->raceSessions->sortBy(fn (RaceSession $session): int => $session->type->weekendOrder())->values();
    }

    public function startsAt(RaceSession $session): CarbonImmutable
    {
        $date = $session->scheduled_date ?? $this->round->date;
        $time = $session->scheduled_time ?? $this->round->time ?? '00:00:00';

        return CarbonImmutable::parse($date->format('Y-m-d').' '.$time, 'UTC');
    }

    public function endsAt(RaceSession $session): CarbonImmutable
    {
        return $session->endsAt();
    }

    public function race(): ?RaceSession
    {
        return $this->round->raceSessions->first(fn (RaceSession $session): bool => $session->type === SessionType::Race);
    }

    public function firstSessionStartsAt(): CarbonImmutable
    {
        return $this->sessions()->map(fn (RaceSession $session) => $this->startsAt($session))->min() ?? $this->lightsOutAt();
    }

    public function lightsOutAt(): CarbonImmutable
    {
        $race = $this->race();

        return $race !== null
            ? $this->startsAt($race)
            : CarbonImmutable::parse($this->round->date->format('Y-m-d').' '.($this->round->time ?? '00:00:00'), 'UTC');
    }

    public function raceEndsAt(): CarbonImmutable
    {
        return $this->race()?->endsAt() ?? $this->lightsOutAt()->addHours(3);
    }

    public function state(CarbonImmutable $now): WeekendState
    {
        return match (true) {
            $now->gte($this->raceEndsAt()) => WeekendState::Finished,
            $now->gte($this->firstSessionStartsAt()) => WeekendState::Underway,
            default => WeekendState::Upcoming,
        };
    }

    /**
     * The groups this weekend has (the sprint only on sprint weekends), in page order.
     *
     * @return list<WeekendGroup>
     */
    public function groups(): array
    {
        return $this->sessions()
            ->map(fn (RaceSession $session): WeekendGroup => WeekendGroup::of($session->type))
            ->unique()
            ->sortBy(fn (WeekendGroup $group): int => $group->order())
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, RaceSession>
     */
    public function sessionsOf(WeekendGroup $group): Collection
    {
        return $this->sessions()->filter(fn (RaceSession $session): bool => WeekendGroup::of($session->type) === $group)->values();
    }

    public function groupStartsAt(WeekendGroup $group): ?CarbonImmutable
    {
        return $this->sessionsOf($group)->map(fn (RaceSession $session) => $this->startsAt($session))->min();
    }

    public function groupHasEnded(WeekendGroup $group, CarbonImmutable $now): bool
    {
        $sessions = $this->sessionsOf($group);

        return $sessions->isNotEmpty() && $sessions->every(fn (RaceSession $session): bool => $now->gte($this->endsAt($session)));
    }

    /**
     * The weekend's dates at the track, first session to race day.
     */
    public function dateRange(bool $withYear = true): string
    {
        return TrackTime::dateRange(
            TrackTime::local($this->round, $this->firstSessionStartsAt()),
            TrackTime::local($this->round, $this->lightsOutAt()),
            $withYear,
        );
    }
}
