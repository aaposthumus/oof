<?php

namespace App\Models;

use Database\Factories\PirelliPressReleaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An F1 release on press.pirelli.com that was read for tyre nominations.
 * Only its address, title and dates are kept, never its text.
 */
#[Fillable(['url', 'title', 'published_at', 'modified_at', 'checked_at', 'suggestions_found'])]
class PirelliPressRelease extends Model
{
    /** @use HasFactory<PirelliPressReleaseFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'modified_at' => 'datetime',
            'checked_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<TyreNominationSuggestion, $this>
     */
    public function suggestions(): HasMany
    {
        return $this->hasMany(TyreNominationSuggestion::class);
    }
}
