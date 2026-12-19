<?php

namespace App\Models;

use Database\Factories\CircuitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A circuit. public_name, when set, is what visitors see instead of the
 * real name: for a circuit whose name holds a team name (Red Bull Ring is
 * Spielberg), since the site never shows a real team name.
 */
#[Fillable(['jolpica_circuit_id', 'openf1_circuit_key', 'name', 'public_name', 'locality', 'country', 'latitude', 'longitude', 'wikipedia_url'])]
class Circuit extends Model
{
    /** @use HasFactory<CircuitFactory> */
    use HasFactory;

    /**
     * The name visitors see.
     */
    public function publicName(): string
    {
        return filled($this->public_name) ? $this->public_name : $this->name;
    }

    /**
     * @return HasMany<Round, $this>
     */
    public function rounds(): HasMany
    {
        return $this->hasMany(Round::class);
    }
}
