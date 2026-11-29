<?php

namespace App\Support\PreRace;

/**
 * What is known on race Sunday before the start: the starting grid, the
 * weather measured during the weekend so far, the forecast for the start,
 * and the tyres run in each session with Pirelli's C-numbers when known.
 *
 * @phpstan-type Driver array{car_number: int, code: ?string, name: ?string, team: ?string}
 * @phpstan-type GridSlot array{position: int, driver: Driver, qualifying_position: ?int, places_moved: ?int, lap_duration: ?float}
 * @phpstan-type Weather array{session: string, samples: int, from: string, until: string, air_temperature: array{min: ?float, max: ?float}, track_temperature: array{min: ?float, max: ?float}, humidity_average: ?float, wind_speed_max: ?float, rainfall: bool}
 * @phpstan-type Reading array{session: string, recorded_at: string, air_temperature: ?float, track_temperature: ?float, humidity: ?float, rainfall: ?bool, wind_speed: ?float, wind_direction: ?int}
 * @phpstan-type Forecast array{time: string, period_hours: int, air_temperature: ?float, relative_humidity: ?float, wind_speed: ?float, wind_from_direction: ?float, cloud_area_fraction: ?float, precipitation_amount: ?float, precipitation_probability: ?float, symbol_code: ?string, updated_at: ?string, attribution: string}
 * @phpstan-type Nomination array{hard: string, medium: string, soft: string, source_type: string, source_url: ?string}
 * @phpstan-type Compound array{compound: string, c_number?: string, stints: int, laps: int, drivers: int}
 * @phpstan-type Tyres array{session: string, compounds: list<Compound>}
 */
final readonly class PreRaceData
{
    /** The grid is OpenF1's starting grid, with grid penalties applied. */
    public const GridFromOpenF1 = 'openf1_starting_grid';

    /** OpenF1 has no grid yet, so the grid is the qualifying order without penalties. */
    public const GridFromQualifying = 'qualifying';

    /** No grid at all: qualifying has not been imported. */
    public const GridUnknown = 'none';

    /**
     * @param  array{year: int, round: int, name: string, circuit: ?string, starts_at: ?string}  $race
     * @param  list<GridSlot>  $grid
     * @param  list<Driver>  $notOnGrid  Cars that qualified but have no grid slot
     * @param  list<Weather>  $weather  One summary per session with readings, in weekend order
     * @param  Reading|null  $latestReading  The last weather reading before the race
     * @param  Forecast|null  $forecast  MET Norway's forecast for the race start
     * @param  Nomination|null  $nomination  Pirelli's dry compounds as C-numbers
     * @param  list<Tyres>  $tyres  Compounds run per session, in weekend order, with C-numbers when the nomination is known
     * @param  list<string>  $dryCompoundsSeen  SOFT, MEDIUM and HARD as far as run this weekend
     * @param  list<string>  $notes  What the data does not cover, for whoever writes the post
     */
    public function __construct(
        public array $race,
        public string $gridSource,
        public ?string $gridUpdatedAt,
        public array $grid,
        public array $notOnGrid,
        public array $weather,
        public ?array $latestReading,
        public ?array $forecast,
        public ?array $nomination,
        public array $tyres,
        public array $dryCompoundsSeen,
        public array $notes,
    ) {}

    /**
     * @return array{race: array{year: int, round: int, name: string, circuit: ?string, starts_at: ?string}, grid: array{source: string, updated_at: ?string, slots: list<GridSlot>, not_on_grid: list<Driver>}, weather: array{sessions: list<Weather>, latest_reading: Reading|null, forecast: Forecast|null}, tyres: array{nomination: Nomination|null, sessions: list<Tyres>, dry_compounds_seen: list<string>}, notes: list<string>}
     */
    public function toArray(): array
    {
        return [
            'race' => $this->race,
            'grid' => [
                'source' => $this->gridSource,
                'updated_at' => $this->gridUpdatedAt,
                'slots' => $this->grid,
                'not_on_grid' => $this->notOnGrid,
            ],
            'weather' => [
                'sessions' => $this->weather,
                'latest_reading' => $this->latestReading,
                'forecast' => $this->forecast,
            ],
            'tyres' => [
                'nomination' => $this->nomination,
                'sessions' => $this->tyres,
                'dry_compounds_seen' => $this->dryCompoundsSeen,
            ],
            'notes' => $this->notes,
        ];
    }
}
