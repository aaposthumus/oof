<?php

namespace App\Support\Races;

use App\Enums\WeekendGroup;
use App\Enums\WeekendState;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The order of the Races page: the top spot ("Next up" with the countdown
 * before the weekend, "This weekend" from its first session until the race
 * has ended), then the finished rounds newest first, then the rounds still
 * to come in calendar order. After the final round there is no top spot
 * until the next calendar is in.
 */
class RacesOverview
{
    /**
     * @param  Collection<int, Weekend>  $weekends  In calendar order
     */
    public function __construct(
        public readonly Collection $weekends,
        private readonly CarbonImmutable $now,
    ) {}

    public function topSpot(): ?Weekend
    {
        return $this->weekends->first(fn (Weekend $weekend): bool => $weekend->state($this->now) !== WeekendState::Finished);
    }

    public function topSpotState(): ?WeekendState
    {
        return $this->topSpot()?->state($this->now);
    }

    /**
     * @return Collection<int, Weekend>
     */
    public function finished(): Collection
    {
        return $this->weekends
            ->filter(fn (Weekend $weekend): bool => $weekend->state($this->now) === WeekendState::Finished)
            ->sortByDesc(fn (Weekend $weekend): int => $weekend->round->round_number)
            ->values();
    }

    /**
     * @return Collection<int, Weekend>
     */
    public function stillToCome(): Collection
    {
        $top = $this->topSpot();

        return $this->weekends
            ->filter(fn (Weekend $weekend): bool => $weekend->state($this->now) !== WeekendState::Finished && $weekend !== $top)
            ->values();
    }

    /**
     * The session groups of a weekend under way, as chips: done ("Practice ✓"),
     * today at the track ("Qualifying · today") or still to come ("Race · Sunday").
     *
     * @return list<array{label: string, state: string}>
     */
    public function chips(Weekend $weekend): array
    {
        $today = TrackTime::local($weekend->round, $this->now)->toDateString();

        return array_map(function (WeekendGroup $group) use ($weekend, $today): array {
            $start = TrackTime::local($weekend->round, $weekend->groupStartsAt($group) ?? $weekend->lightsOutAt());

            return match (true) {
                $weekend->groupHasEnded($group, $this->now) => ['label' => $group->label().' ✓', 'state' => 'done'],
                $start->toDateString() <= $today => ['label' => $group->label().' · today', 'state' => 'today'],
                default => ['label' => $group->label().' · '.$start->format('l'), 'state' => 'later'],
            };
        }, $weekend->groups());
    }

    /**
     * The next group still to run, for the mobile line: "Qualifying today", "Race Sunday".
     */
    public function nextUp(Weekend $weekend): ?string
    {
        $today = TrackTime::local($weekend->round, $this->now)->toDateString();

        foreach ($weekend->groups() as $group) {
            if (! $weekend->groupHasEnded($group, $this->now)) {
                $start = TrackTime::local($weekend->round, $weekend->groupStartsAt($group) ?? $weekend->lightsOutAt());

                return $group->label().' '.($start->toDateString() <= $today ? 'today' : $start->format('l'));
            }
        }

        return null;
    }
}
