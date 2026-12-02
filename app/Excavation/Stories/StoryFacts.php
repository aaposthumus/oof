<?php

namespace App\Excavation\Stories;

use App\Excavation\Support\EvidenceSummary;
use App\Models\HistoricMoment;
use App\Models\Result;
use Illuminate\Database\Eloquent\Builder;

/**
 * The facts a story may use, all from our own database: the race, its date
 * and circuit, the candidate's type and evidence, and the race result (the
 * top of the classification plus the candidate's own driver). Results with
 * a skipped status (injury, illness, a fatal accident) are left out, as
 * excavation leaves them out.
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

        return array_filter([
            'race' => "{$round->season->year} {$round->name}",
            'season' => $round->season->year,
            'round_number' => $round->round_number,
            'date' => $round->date?->toDateString() ?? $moment->date->toDateString(),
            'circuit' => $round->circuit ? array_filter([
                'name' => $round->circuit->name,
                'locality' => $round->circuit->locality,
                'country' => $round->circuit->country,
            ]) : null,
            'moment' => $candidate ? array_filter([
                'type' => EvidenceSummary::typeLabel($candidate->type),
                'summary' => EvidenceSummary::summary($candidate),
                'driver' => $candidate->driver ? "{$candidate->driver->given_name} {$candidate->driver->family_name}" : null,
                'team' => $candidate->seasonTeam?->name,
                'evidence' => collect($candidate->evidence)->except('raw_score')->all(),
            ], fn ($value) => $value !== null) : null,
            'race_result' => self::results($moment, $candidate?->driver_id),
        ], fn ($value) => $value !== null && $value !== []);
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
            ->map(fn (Result $result) => array_filter([
                'position' => $result->position_text,
                'driver' => "{$result->driverEntry->driver->given_name} {$result->driverEntry->driver->family_name}",
                'team' => $result->driverEntry->seasonTeam?->name,
                'grid' => $result->grid ?: null,
                'laps' => $result->laps_completed,
                'status' => $result->status,
                'time' => $result->time_text,
                'points' => $result->points !== null ? (float) $result->points : null,
            ], fn ($value) => $value !== null && $value !== ''))
            ->values()
            ->all();
    }
}
