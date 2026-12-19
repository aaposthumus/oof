<?php

namespace App\Support\Headlines;

use App\Enums\HeadlineKind;
use App\Enums\HeadlineStatus;
use App\Models\RaceHeadline;
use App\Models\Round;
use App\Support\Home\HomeTop;
use App\Support\Races\RaceCalendar;
use App\Support\Races\Weekend;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Which headlines are due now, for the hourly run (oof:headlines):
 *
 * - the preview of the round the top of Home previews (from the Wednesday
 *   before it; before round 1, round 1 from the reveal on), once;
 * - the outcome of every round of the current season once its awards are
 *   final (HeadlineFacts::outcomeIsReady);
 * - again, the outcome of any round, current or archive, whose awards or
 *   standings changed since it was written (a stewards' decision, a rule
 *   change) in a way its facts show, unless it was edited by hand or
 *   removed. When the facts are the same (a change outside the top five,
 *   say), only the new fingerprint is stored and the text is left alone.
 *
 * A rejected or skipped headline is not retried while its facts stay the same.
 */
class DueHeadlines
{
    public function __construct(
        private readonly RaceCalendar $calendar,
        private readonly HeadlineFacts $facts,
    ) {}

    /**
     * @return Collection<int, array{round: Round, kind: HeadlineKind, reason: string}>
     */
    public function at(CarbonImmutable $now): Collection
    {
        $rounds = $this->calendar->rounds($this->calendar->season(RaceCalendar::currentYear()));
        $existing = RaceHeadline::query()->get()->keyBy(fn (RaceHeadline $headline): string => $headline->round_id.':'.$headline->kind->value);
        $due = collect();

        $top = HomeTop::at($rounds->map(fn (Round $round): Weekend => new Weekend($round))->values(), $now);

        if ($top->isPreview && ! $existing->has($top->weekend->round->id.':'.HeadlineKind::Preview->value)) {
            $due->push(['round' => $top->weekend->round, 'kind' => HeadlineKind::Preview, 'reason' => 'preview is up']);
        }

        foreach ($rounds as $round) {
            if (! $existing->has($round->id.':'.HeadlineKind::Outcome->value) && HeadlineFacts::outcomeIsReady($round, $now)) {
                $due->push(['round' => $round, 'kind' => HeadlineKind::Outcome, 'reason' => 'awards are final']);
            }
        }

        $existing
            ->filter(fn (RaceHeadline $headline): bool => $headline->kind === HeadlineKind::Outcome
                && $headline->status !== HeadlineStatus::Removed
                && ! $headline->isEdited())
            ->each(function (RaceHeadline $headline) use ($due, $now): void {
                $round = $headline->round()->with(['season', 'circuit', 'raceSessions'])->first();

                if ($round === null || $headline->fingerprint === HeadlineFacts::fingerprint($round) || ! HeadlineFacts::outcomeIsReady($round, $now)) {
                    return;
                }

                $input = $this->facts->outcome($round);

                if (HeadlineFacts::same($input->facts, $headline->facts ?? [])) {
                    $headline->update(['fingerprint' => $input->fingerprint]);

                    return;
                }

                $due->push(['round' => $round, 'kind' => HeadlineKind::Outcome, 'reason' => 'awards changed']);
            });

        return $due->values();
    }
}
