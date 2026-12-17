<?php

namespace App\Support\Headlines;

use App\Enums\HeadlineKind;
use App\Models\RaceHeadline;
use App\Models\Round;
use App\Support\Races\StampLocks;

/**
 * The headline and intro a page shows at the top of a race, in place of
 * the facts line: the published headline of that kind, with the hand edit
 * winning. None (so the facts show) when there is no published headline,
 * when a generated one sits on a weekend now flagged as sensitive, or
 * while a stamp it names is locked this season (archive stamps lock again
 * every new season).
 */
class RaceStory
{
    public function __construct(private readonly StampLocks $locks) {}

    /**
     * @return array{headline: string, intro: string}|null
     */
    public function for(Round $round, HeadlineKind $kind): ?array
    {
        $headline = RaceHeadline::query()->published()->where('round_id', $round->id)->where('kind', $kind)->first();

        if ($headline === null || blank($headline->headline()) || blank($headline->intro())) {
            return null;
        }

        if (! $headline->isEdited() && HeadlineFacts::isSensitive($round)) {
            return null;
        }

        $year = $round->season->year;

        foreach ($headline->stamp_ids ?? [] as $achievementId) {
            if ($this->locks->isLocked((int) $achievementId, $year)) {
                return null;
            }
        }

        return ['headline' => $headline->headline(), 'intro' => $headline->intro()];
    }
}
