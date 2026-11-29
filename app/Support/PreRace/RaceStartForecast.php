<?php

namespace App\Support\PreRace;

use App\Models\Circuit;
use Carbon\CarbonImmutable;

/**
 * MET Norway's forecast for the hour a race starts, at its circuit. Only a
 * race ahead and within the forecast horizon is requested.
 */
class RaceStartForecast
{
    public function __construct(private MetNoClient $client) {}

    /**
     * @return array{time: string, period_hours: int, air_temperature: ?float, relative_humidity: ?float, wind_speed: ?float, wind_from_direction: ?float, cloud_area_fraction: ?float, precipitation_amount: ?float, precipitation_probability: ?float, symbol_code: ?string, updated_at: ?string, attribution: string}|null
     *                                                                                                                                                                                                                                                                                                                        Null for a race that started, is beyond the horizon, or a circuit without coordinates
     */
    public function for(Circuit $circuit, CarbonImmutable $startsAt): ?array
    {
        if ($circuit->latitude === null || $circuit->longitude === null
            || $startsAt->lte(now())
            || $startsAt->gt(now()->addDays(config('metno.horizon_days')))) {
            return null;
        }

        $document = $this->client->forecast((float) $circuit->latitude, (float) $circuit->longitude);

        return $this->atStart($document, $startsAt->utc());
    }

    /**
     * The step that holds the start: the hourly step of the start's hour, or
     * further ahead, where steps are 6 hours apart, the last step before it.
     *
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>|null
     */
    public function atStart(array $document, CarbonImmutable $startsAt): ?array
    {
        $step = null;

        foreach ($document['properties']['timeseries'] ?? [] as $candidate) {
            if (CarbonImmutable::parse($candidate['time'])->lte($startsAt)) {
                $step = $candidate;
            }
        }

        if ($step === null) {
            return null;
        }

        $period = isset($step['data']['next_1_hours']) ? 1 : 6;
        $next = $step['data']["next_{$period}_hours"] ?? null;

        if ($next === null || CarbonImmutable::parse($step['time'])->addHours($period)->lte($startsAt)) {
            return null;
        }

        $instant = $step['data']['instant']['details'] ?? [];

        return [
            'time' => CarbonImmutable::parse($step['time'])->toIso8601ZuluString(),
            'period_hours' => $period,
            'air_temperature' => $this->number($instant['air_temperature'] ?? null),
            'relative_humidity' => $this->number($instant['relative_humidity'] ?? null),
            'wind_speed' => $this->number($instant['wind_speed'] ?? null),
            'wind_from_direction' => $this->number($instant['wind_from_direction'] ?? null),
            'cloud_area_fraction' => $this->number($instant['cloud_area_fraction'] ?? null),
            'precipitation_amount' => $this->number($next['details']['precipitation_amount'] ?? null),
            'precipitation_probability' => $this->number($next['details']['probability_of_precipitation'] ?? null),
            'symbol_code' => $next['summary']['symbol_code'] ?? null,
            'updated_at' => $document['properties']['meta']['updated_at'] ?? null,
            'attribution' => config('metno.attribution'),
        ];
    }

    private function number(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }
}
