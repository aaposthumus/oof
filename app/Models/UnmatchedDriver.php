<?php

namespace App\Models;

use App\Enums\DriverMatchStatus;
use Database\Factories\UnmatchedDriverFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * A Jolpica driverId the import did not know. Until a person links it to an
 * existing driver or confirms it as a new one, the import skips that
 * driver's rows. A linked one is an alias from then on: the import reads
 * that driverId as the driver it was linked to.
 */
#[Fillable(['jolpica_driver_id', 'given_name', 'family_name', 'code', 'permanent_number', 'date_of_birth', 'nationality', 'wikipedia_url', 'seasons', 'status', 'driver_id', 'resolved_at'])]
class UnmatchedDriver extends Model
{
    /** @use HasFactory<UnmatchedDriverFactory> */
    use HasFactory;

    /**
     * Jolpica endpoints that name drivers, normalized again once one is resolved.
     */
    public const ENDPOINTS = ['results', 'sprint', 'qualifying', 'driverstandings', 'pitstops', 'laps'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'seasons' => 'array',
            'status' => DriverMatchStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Driver, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Note a driver the import met in a season, as needing matching the first time.
     *
     * @param  array<string, mixed>  $attributes  Driver attributes as CoreResolver::driverAttributes() gives them
     */
    public static function record(string $jolpicaDriverId, array $attributes, int $year): self
    {
        $unmatched = self::firstOrNew(['jolpica_driver_id' => $jolpicaDriverId], ['status' => DriverMatchStatus::NeedsMatching, 'seasons' => []]);
        $seasons = collect($unmatched->seasons)->push($year)->unique()->sort()->values()->all();

        $unmatched->fill([...$attributes, 'seasons' => $seasons])->save();

        return $unmatched;
    }

    public function name(): string
    {
        return "{$this->given_name} {$this->family_name}";
    }

    /**
     * The same person as a driver we already have: his rows go to that driver.
     */
    public function linkTo(Driver $driver): void
    {
        $this->resolve(fn () => $this->update(['status' => DriverMatchStatus::Linked, 'driver_id' => $driver->id, 'resolved_at' => now()]));
    }

    /**
     * Someone new: he becomes a driver with this driverId.
     */
    public function confirmAsNew(): Driver
    {
        if (Driver::where('jolpica_driver_id', $this->jolpica_driver_id)->exists()) {
            throw new LogicException("A driver {$this->jolpica_driver_id} already exists.");
        }

        return $this->resolve(function (): Driver {
            $driver = Driver::create([
                'jolpica_driver_id' => $this->jolpica_driver_id,
                ...$this->only(['given_name', 'family_name', 'code', 'permanent_number', 'date_of_birth', 'nationality', 'wikipedia_url']),
            ]);

            $this->update(['status' => DriverMatchStatus::ConfirmedNew, 'driver_id' => $driver->id, 'resolved_at' => now()]);

            return $driver;
        });
    }

    /**
     * Apply a decision and mark the responses naming him for normalizing
     * again, so the rows that were skipped come in on the next run.
     *
     * @template T
     *
     * @param  callable(): T  $decide
     * @return T
     */
    private function resolve(callable $decide): mixed
    {
        if ($this->status !== DriverMatchStatus::NeedsMatching) {
            throw new LogicException("{$this->jolpica_driver_id} is already {$this->status->value}.");
        }

        return DB::transaction(function () use ($decide) {
            $result = $decide();

            RawResponse::query()
                ->where('source', 'jolpica')
                ->whereIn('endpoint', self::ENDPOINTS)
                ->whereIn('season', $this->seasons)
                ->update(['normalized_at' => null]);

            return $result;
        });
    }
}
