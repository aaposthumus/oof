<?php

namespace App\Support\Home;

use App\Enums\WeekendState;
use App\Support\Races\TrackTime;
use App\Support\Races\Weekend;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * What the top of the home page shows, and whose stamps fill "New stamps
 * this weekend". The outcome of the last race, until the preview of the
 * next round takes over on the Wednesday before it (at the track, from
 * midnight); the preview stays up through the weekend until the race has
 * ended, when that race's outcome replaces it. Before round 1 the top is
 * the preview of round 1. The stamps are the top round's, except between
 * the Wednesday switch and the first session, when they are still the
 * last race's ("Last time out").
 */
final class HomeTop
{
    private function __construct(
        public readonly ?Weekend $weekend,
        public readonly bool $isPreview,
        public readonly ?Weekend $stampsWeekend,
        public readonly bool $isLastTimeOut,
    ) {}

    /**
     * @param  Collection<int, Weekend>  $weekends  The season's, in calendar order
     */
    public static function at(Collection $weekends, CarbonImmutable $now): self
    {
        $last = $weekends->last(fn (Weekend $weekend): bool => $weekend->state($now) === WeekendState::Finished);
        $next = $weekends->first(fn (Weekend $weekend): bool => $weekend->state($now) !== WeekendState::Finished);

        if ($next !== null && ($last === null || $now->gte(self::previewFrom($next)))) {
            $underway = $next->state($now) === WeekendState::Underway;

            return new self($next, true, $underway ? $next : $last, ! $underway && $last !== null);
        }

        return new self($last, false, $last, false);
    }

    /**
     * Midnight at the track on the Wednesday before the weekend's first session.
     */
    public static function previewFrom(Weekend $weekend): CarbonImmutable
    {
        return TrackTime::local($weekend->round, $weekend->firstSessionStartsAt())
            ->startOfDay()
            ->previous(CarbonInterface::WEDNESDAY)
            ->utc();
    }
}
