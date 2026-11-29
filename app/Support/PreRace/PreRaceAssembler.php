<?php

namespace App\Support\PreRace;

use App\Enums\SessionType;
use App\Models\DriverEntry;
use App\Models\RaceSession;
use App\Models\Round;
use App\Models\StartingGridSlot;
use App\Models\Stint;
use App\Models\TyreNomination;
use App\Models\WeatherSample;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Assembles the pre-race data of one round: OpenF1's starting grid (keyed by
 * the qualifying session) with Jolpica's qualifying order beside it, the
 * weather readings of the sessions before the race, MET Norway's forecast
 * for the race start, and the tyre compounds run so far with Pirelli's
 * C-numbers when the round's nomination is known. Only the forecast is
 * fetched; everything else is read from the database.
 */
class PreRaceAssembler
{
    public function __construct(private RaceStartForecast $forecast) {}

    /** Compounds in the order a post lists them; any others follow. */
    private const CompoundOrder = ['SOFT', 'MEDIUM', 'HARD', 'INTERMEDIATE', 'WET'];

    private const DryCompounds = ['SOFT', 'MEDIUM', 'HARD'];

    public function assemble(Round $round): PreRaceData
    {
        $round->loadMissing(['season', 'circuit', 'raceSessions.openF1Session', 'tyreNomination']);

        $sessionsBeforeRace = $round->raceSessions
            ->reject(fn (RaceSession $session) => $session->type === SessionType::Race)
            ->sortBy(fn (RaceSession $session) => $session->type->weekendOrder())
            ->values();

        $qualifying = $round->raceSessions->firstWhere('type', SessionType::Qualifying);
        [$gridSource, $gridUpdatedAt, $grid, $notOnGrid] = $this->grid($qualifying);

        $race = $this->race($round);
        [$weather, $latestReading] = $this->weather($sessionsBeforeRace);
        [$forecast, $forecastProblem] = $this->forecast($round, $race['starts_at']);
        $nomination = $round->tyreNomination;
        $tyres = $this->tyres($sessionsBeforeRace, $nomination);
        $dryCompoundsSeen = array_values(array_intersect(
            self::DryCompounds,
            collect($tyres)->flatMap(fn (array $session) => array_column($session['compounds'], 'compound'))->unique()->all(),
        ));

        return new PreRaceData(
            race: $race,
            gridSource: $gridSource,
            gridUpdatedAt: $gridUpdatedAt,
            grid: $grid,
            notOnGrid: $notOnGrid,
            weather: $weather,
            latestReading: $latestReading,
            forecast: $forecast,
            nomination: $nomination === null ? null : [
                'hard' => "C{$nomination->hard}",
                'medium' => "C{$nomination->medium}",
                'soft' => "C{$nomination->soft}",
                'source_type' => $nomination->source_type->value,
                'source_url' => $nomination->source_url,
            ],
            tyres: $tyres,
            dryCompoundsSeen: $dryCompoundsSeen,
            notes: $this->notes($gridSource, $notOnGrid, $weather, $forecast, $forecastProblem, $nomination),
        );
    }

    /**
     * @return array{year: int, round: int, name: string, circuit: ?string, starts_at: ?string}
     */
    private function race(Round $round): array
    {
        $race = $round->raceSessions->firstWhere('type', SessionType::Race);
        $startsAt = $race?->openF1Session?->date_start;

        if ($startsAt === null && $round->date !== null) {
            $date = $race?->scheduled_date ?? $round->date;
            $time = $race?->scheduled_time ?? $round->time;
            $startsAt = $time === null ? null : CarbonImmutable::parse($date->format('Y-m-d').' '.$time, 'UTC');
        }

        return [
            'year' => $round->season->year,
            'round' => $round->round_number,
            'name' => $round->name,
            'circuit' => $round->circuit?->name,
            'starts_at' => $startsAt === null ? null : CarbonImmutable::parse($startsAt)->toIso8601ZuluString(),
        ];
    }

    /**
     * The forecast for the race start, or why there is none.
     *
     * @return array{0: ?array<string, mixed>, 1: ?string}
     */
    private function forecast(Round $round, ?string $startsAt): array
    {
        if ($round->circuit === null || $startsAt === null) {
            return [null, 'the race has no circuit or start time'];
        }

        try {
            $forecast = $this->forecast->for($round->circuit, CarbonImmutable::parse($startsAt));
        } catch (RequestException|ConnectionException|RuntimeException $exception) {
            return [null, $exception->getMessage()];
        }

        return [$forecast, $forecast === null ? 'the race is not ahead within the forecast range' : null];
    }

    /**
     * OpenF1's starting grid when stored, else the qualifying order.
     *
     * @return array{0: string, 1: ?string, 2: list<array<string, mixed>>, 3: list<array<string, mixed>>}
     */
    private function grid(?RaceSession $qualifying): array
    {
        if ($qualifying === null) {
            return [PreRaceData::GridUnknown, null, [], []];
        }

        $entries = $qualifying->driverEntries()->with(['driver', 'seasonTeam', 'qualifyingResult'])->get()->keyBy('car_number');
        $slots = $qualifying->startingGridSlots()->orderBy('position')->get();

        if ($slots->isEmpty()) {
            $grid = $entries
                ->filter(fn (DriverEntry $entry) => $entry->qualifyingResult?->position !== null)
                ->sortBy(fn (DriverEntry $entry) => $entry->qualifyingResult->position)
                ->map(fn (DriverEntry $entry) => [
                    'position' => $entry->qualifyingResult->position,
                    'driver' => $this->driver($entry->car_number, $entry),
                    'qualifying_position' => $entry->qualifyingResult->position,
                    'places_moved' => null,
                    'lap_duration' => null,
                ])->values()->all();

            return [$entries->isEmpty() ? PreRaceData::GridUnknown : PreRaceData::GridFromQualifying, null, $grid, []];
        }

        $entriesById = $entries->keyBy('id');

        $grid = $slots->map(function (StartingGridSlot $slot) use ($entries, $entriesById) {
            $entry = $entriesById->get($slot->driver_entry_id) ?? $entries->get($slot->driver_number);
            $qualifyingPosition = $entry?->qualifyingResult?->position;

            return [
                'position' => $slot->position,
                'driver' => $this->driver($slot->driver_number, $entry),
                'qualifying_position' => $qualifyingPosition,
                'places_moved' => $qualifyingPosition === null ? null : $slot->position - $qualifyingPosition,
                'lap_duration' => $slot->lap_duration_millis === null ? null : $slot->lap_duration_millis / 1000,
            ];
        })->all();

        $onGrid = $slots->pluck('driver_number')->all();
        $notOnGrid = $entries
            ->reject(fn (DriverEntry $entry, int $carNumber) => in_array($carNumber, $onGrid, true))
            ->sortBy(fn (DriverEntry $entry) => $entry->qualifyingResult?->position ?? PHP_INT_MAX)
            ->map(fn (DriverEntry $entry) => $this->driver($entry->car_number, $entry))
            ->values()->all();

        return [PreRaceData::GridFromOpenF1, CarbonImmutable::parse($slots->max('updated_at'))->toIso8601ZuluString(), $grid, $notOnGrid];
    }

    /**
     * @return array{car_number: int, code: ?string, name: ?string, team: ?string}
     */
    private function driver(int $carNumber, ?DriverEntry $entry): array
    {
        return [
            'car_number' => $carNumber,
            'code' => $entry?->driver?->code,
            'name' => $entry?->driver === null ? null : trim($entry->driver->given_name.' '.$entry->driver->family_name),
            'team' => $entry?->seasonTeam?->name,
        ];
    }

    /**
     * A summary of the readings of each session, and the last reading of all.
     * A track temperature of exactly 0 is a sensor dropout (the lowest real
     * one stored is 10.9) and counts as missing.
     *
     * @param  Collection<int, RaceSession>  $sessions
     * @return array{0: list<array<string, mixed>>, 1: ?array<string, mixed>}
     */
    private function weather(Collection $sessions): array
    {
        $samples = WeatherSample::query()
            ->whereIn('race_session_id', $sessions->pluck('id'))
            ->orderBy('recorded_at')
            ->get()
            ->each(function (WeatherSample $sample) {
                if ($sample->track_temperature !== null && (float) $sample->track_temperature === 0.0) {
                    $sample->track_temperature = null;
                }
            })
            ->groupBy('race_session_id');

        $summaries = [];
        $latest = null;

        foreach ($sessions as $session) {
            $readings = $samples->get($session->id);

            if ($readings === null) {
                continue;
            }

            $summaries[] = [
                'session' => $session->type->label(),
                'samples' => $readings->count(),
                'from' => $readings->first()->recorded_at->toIso8601ZuluString(),
                'until' => $readings->last()->recorded_at->toIso8601ZuluString(),
                'air_temperature' => $this->range($readings, 'air_temperature'),
                'track_temperature' => $this->range($readings, 'track_temperature'),
                'humidity_average' => $this->rounded($readings->whereNotNull('humidity')->avg('humidity')),
                'wind_speed_max' => $this->rounded($readings->max('wind_speed')),
                'rainfall' => $readings->contains('rainfall', true),
            ];

            $last = $readings->last();

            if ($latest === null || $last->recorded_at->gt($latest->recorded_at)) {
                $latest = $last->setRelation('raceSession', $session);
            }
        }

        return [$summaries, $latest === null ? null : [
            'session' => $latest->raceSession->type->label(),
            'recorded_at' => $latest->recorded_at->toIso8601ZuluString(),
            'air_temperature' => $this->rounded($latest->air_temperature),
            'track_temperature' => $this->rounded($latest->track_temperature),
            'humidity' => $this->rounded($latest->humidity),
            'rainfall' => $latest->rainfall,
            'wind_speed' => $this->rounded($latest->wind_speed),
            'wind_direction' => $latest->wind_direction,
        ]];
    }

    /**
     * @param  Collection<int, WeatherSample>  $readings
     * @return array{min: ?float, max: ?float}
     */
    private function range(Collection $readings, string $column): array
    {
        return ['min' => $this->rounded($readings->min($column)), 'max' => $this->rounded($readings->max($column))];
    }

    private function rounded(mixed $value): ?float
    {
        return $value === null ? null : round((float) $value, 1);
    }

    /**
     * The compounds run in each session: stints, laps and cars per compound,
     * with the C-number of each dry compound when the nomination is known.
     *
     * @param  Collection<int, RaceSession>  $sessions
     * @return list<array{session: string, compounds: list<array{compound: string, c_number?: string, stints: int, laps: int, drivers: int}>}>
     */
    private function tyres(Collection $sessions, ?TyreNomination $nomination): array
    {
        $stints = Stint::query()
            ->whereIn('race_session_id', $sessions->pluck('id'))
            ->whereNotNull('compound')
            ->get()
            ->groupBy('race_session_id');

        $result = [];

        foreach ($sessions as $session) {
            $sessionStints = $stints->get($session->id);

            if ($sessionStints === null) {
                continue;
            }

            $result[] = [
                'session' => $session->type->label(),
                'compounds' => $sessionStints
                    ->groupBy('compound')
                    ->map(fn (Collection $group, string $compound) => [
                        'compound' => $compound,
                        ...($nomination?->cNumberFor($compound) === null ? [] : ['c_number' => $nomination->cNumberFor($compound)]),
                        'stints' => $group->count(),
                        'laps' => $group->sum(fn (Stint $stint) => $stint->lap_start === null || $stint->lap_end === null ? 0 : $stint->lap_end - $stint->lap_start + 1),
                        'drivers' => $group->pluck('driver_number')->unique()->count(),
                    ])
                    ->sortBy(fn (array $compound) => [$this->compoundRank($compound['compound']), $compound['compound']])
                    ->values()->all(),
            ];
        }

        return $result;
    }

    private function compoundRank(string $compound): int
    {
        $rank = array_search($compound, self::CompoundOrder, true);

        return $rank === false ? count(self::CompoundOrder) : $rank;
    }

    /**
     * @param  list<array<string, mixed>>  $notOnGrid
     * @param  list<array<string, mixed>>  $weather
     * @param  array<string, mixed>|null  $forecast
     * @return list<string>
     */
    private function notes(string $gridSource, array $notOnGrid, array $weather, ?array $forecast, ?string $forecastProblem, ?TyreNomination $nomination): array
    {
        $notes = [
            'OpenF1\'s grid applies grid penalties but not pit lane starts or cars withdrawn on Sunday; check the FIA final starting grid.',
            'The weekend weather is measured at the track during the sessions so far; the forecast is MET Norway\'s for the race start.',
        ];

        if ($gridSource === PreRaceData::GridFromQualifying) {
            $notes[] = 'OpenF1 has no starting grid stored for this round: the grid is the qualifying order, without penalties.';
        }

        if ($notOnGrid !== []) {
            $notes[] = 'Some cars that qualified have no grid slot.';
        }

        if ($weather === []) {
            $notes[] = 'No weather readings are stored for this weekend yet.';
        }

        if ($forecast === null) {
            $notes[] = 'No forecast: '.rtrim((string) $forecastProblem, '.').'.';
        } elseif ($forecast['period_hours'] > 1) {
            $notes[] = "The forecast is for the {$forecast['period_hours']}-hour period from {$forecast['time']}: the race is beyond MET Norway's hourly range.";
        }

        if ($nomination === null) {
            $notes[] = 'Pirelli\'s nomination for this round is not stored: compounds are SOFT, MEDIUM and HARD without C-numbers.';
        }

        return $notes;
    }
}
