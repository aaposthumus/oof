<?php

namespace App\Models;

use Database\Factories\RoundFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A round of a season. Its name, short name and country are its own and are
 * never derived from the circuit it was held at. A round can be excluded
 * from OOF Classics by hand (is_excluded_from_classics).
 */
#[Fillable(['season_id', 'round_number', 'circuit_id', 'name', 'short_name', 'country_name', 'country_code', 'jolpica_race_name', 'openf1_meeting_key', 'date', 'time', 'wikipedia_url', 'is_excluded_from_classics', 'flag_waver_posted_at'])]
class Round extends Model
{
    /** @use HasFactory<RoundFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_excluded_from_classics' => 'boolean',
            'flag_waver_posted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Season, $this>
     */
    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    /**
     * @return BelongsTo<Circuit, $this>
     */
    public function circuit(): BelongsTo
    {
        return $this->belongsTo(Circuit::class);
    }

    /**
     * @return HasMany<RaceSession, $this>
     */
    public function raceSessions(): HasMany
    {
        return $this->hasMany(RaceSession::class);
    }

    /**
     * @return HasMany<DriverStanding, $this>
     */
    public function driverStandings(): HasMany
    {
        return $this->hasMany(DriverStanding::class);
    }

    /**
     * @return HasMany<ConstructorStanding, $this>
     */
    public function constructorStandings(): HasMany
    {
        return $this->hasMany(ConstructorStanding::class);
    }

    /**
     * @return HasMany<MomentSensitivity, $this>
     */
    public function momentSensitivities(): HasMany
    {
        return $this->hasMany(MomentSensitivity::class);
    }

    /**
     * @return HasOne<ClassicRace, $this>
     */
    public function classicRace(): HasOne
    {
        return $this->hasOne(ClassicRace::class);
    }

    /**
     * @return HasOne<TyreNomination, $this>
     */
    public function tyreNomination(): HasOne
    {
        return $this->hasOne(TyreNomination::class);
    }
}
