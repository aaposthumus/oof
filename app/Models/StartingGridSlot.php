<?php

namespace App\Models;

use Database\Factories\StartingGridSlotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A car's slot on OpenF1's starting grid. OpenF1 keys the grid by the
 * qualifying session it follows from (sprint qualifying for the sprint), so
 * the slot belongs to that session and its entry is the qualifying entry.
 * Grid penalties are applied; pit lane starts decided on race day are not.
 */
#[Fillable(['race_session_id', 'driver_number', 'driver_entry_id', 'position', 'lap_duration_millis'])]
class StartingGridSlot extends Model
{
    /** @use HasFactory<StartingGridSlotFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<RaceSession, $this>
     */
    public function raceSession(): BelongsTo
    {
        return $this->belongsTo(RaceSession::class);
    }

    /**
     * @return BelongsTo<DriverEntry, $this>
     */
    public function driverEntry(): BelongsTo
    {
        return $this->belongsTo(DriverEntry::class);
    }
}
