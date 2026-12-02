<?php

namespace App\Excavation\Stories;

use App\Enums\MomentCandidateStatus;
use App\Excavation\Support\EvidenceSummary;
use App\Models\HistoricMoment;
use App\Models\MomentCandidate;
use App\Models\Result;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * The facts a story may use: from our own database the race, its date and
 * circuit, the candidate's type and evidence, the driver's age on the day,
 * the other findings for the same driver (or, for a race-level candidate,
 * the same race) in that round, and the race result (the top of the
 * classification plus the candidate's own driver); and the editor's notes,
 * facts a person supplied. Results with a skipped status (injury, illness,
 * a fatal accident) are left out, as excavation leaves them out, and so are
 * blocked or sensitive findings.
 *
 * A team is given as "constructor": the make of car. Our data has no
 * entrant, so two drivers with the same constructor were not necessarily
 * teammates.
 */
class StoryFacts
{
    /**
     * Rows of the classification given, from the winner down.
     */
    private const RESULT_ROWS = 10;

    /**
     * @return array<string, mixed>
     */
    public static function for(HistoricMoment $moment): array
    {
        $moment->loadMissing('round.season', 'round.circuit', 'momentCandidate.driver', 'momentCandidate.seasonTeam');

        $round = $moment->round;
        $candidate = $moment->momentCandidate;
        $raceDate = $round->date ?? $moment->date;

        return self::withoutEmpty([
            'race' => "{$round->season->year} {$round->name}",
            'season' => $round->season->year,
            'round_number' => $round->round_number,
            'date' => $raceDate->toDateString(),
            'circuit' => $round->circuit ? self::withoutEmpty([
                'name' => $round->circuit->name,
                'locality' => $round->circuit->locality,
                'country' => $round->circuit->country,
            ]) : null,
            'moment' => $candidate ? self::withoutEmpty([
                ...self::finding($candidate),
                'driver' => $candidate->driver ? "{$candidate->driver->given_name} {$candidate->driver->family_name}" : null,
                'driver_age_on_the_day' => $candidate->driver?->date_of_birth ? self::age($candidate->driver->date_of_birth, $raceDate) : null,
                'constructor' => $candidate->seasonTeam?->name,
            ]) : null,
            'other_findings' => $candidate ? self::otherFindings($candidate) : null,
            'race_result' => self::results($moment, $candidate?->driver_id),
            'editor_notes' => filled($moment->draft_notes) ? trim($moment->draft_notes) : null,
        ]);
    }

    /**
     * @return array{type: string, summary: string, evidence: array<string, mixed>}
     */
    private static function finding(MomentCandidate $candidate): array
    {
        return [
            'type' => EvidenceSummary::typeLabel($candidate->type),
            'summary' => EvidenceSummary::summary($candidate),
            'evidence' => collect($candidate->evidence)->except('raw_score')->all(),
        ];
    }

    /**
     * The other candidates of the same round and the same driver (for a
     * race-level candidate: the other race-level ones), best first.
     *
     * @return list<array{type: string, summary: string, evidence: array<string, mixed>}>
     */
    private static function otherFindings(MomentCandidate $candidate): array
    {
        return MomentCandidate::query()
            ->where('round_id', $candidate->round_id)
            ->whereKeyNot($candidate->getKey())
            ->when(
                $candidate->driver_id !== null,
                fn (Builder $query) => $query->where('driver_id', $candidate->driver_id),
                fn (Builder $query) => $query->whereNull('driver_id'),
            )
            ->where('status', '!=', MomentCandidateStatus::Blocked)
            ->where('is_sensitive', false)
            ->orderByComparableScore()
            ->get()
            ->map(fn (MomentCandidate $other) => self::finding($other))
            ->all();
    }

    /**
     * For example "22 years and 104 days".
     */
    private static function age(CarbonInterface $born, CarbonInterface $on): string
    {
        $years = (int) $born->diffInYears($on);
        $days = (int) $born->copy()->addYears($years)->diffInDays($on);

        return "{$years} years and {$days} ".($days === 1 ? 'day' : 'days');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function results(HistoricMoment $moment, ?int $driverId): array
    {
        return Result::query()
            ->race()
            ->whereHas('driverEntry.raceSession', fn (Builder $session) => $session->where('round_id', $moment->round_id))
            ->whereNotIn('status', config('excavators.skipped_statuses'))
            ->with('driverEntry.driver', 'driverEntry.seasonTeam')
            ->orderBy('classification_order')
            ->get()
            ->filter(fn (Result $result, int $index) => $index < self::RESULT_ROWS || ($driverId !== null && $result->driverEntry->driver_id === $driverId))
            ->map(fn (Result $result) => self::withoutEmpty([
                'position' => $result->position_text,
                'driver' => "{$result->driverEntry->driver->given_name} {$result->driverEntry->driver->family_name}",
                'constructor' => $result->driverEntry->seasonTeam?->name,
                'grid' => $result->grid ?: null,
                'laps' => $result->laps_completed,
                'status' => $result->status,
                'time' => $result->time_text,
                'points' => $result->points !== null ? (float) $result->points : null,
            ]))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function withoutEmpty(array $values): array
    {
        return array_filter($values, fn ($value) => $value !== null && $value !== '' && $value !== []);
    }
}
