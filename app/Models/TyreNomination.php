<?php

namespace App\Models;

use App\Enums\TyreNominationSource;
use Database\Factories\TyreNominationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pirelli's three dry compounds for a round, as C-numbers (hard = 1 is C1).
 * C1 to C6 exist; 2026 uses C1 to C5. The C-numbers of 2023 onwards only:
 * Pirelli renumbered its range for 2023.
 */
#[Fillable(['round_id', 'hard', 'medium', 'soft', 'source_type', 'source_url'])]
class TyreNomination extends Model
{
    /** @use HasFactory<TyreNominationFactory> */
    use HasFactory;

    public const LowestCompound = 1;

    public const HighestCompound = 6;

    protected static function booted(): void
    {
        static::saved(fn (TyreNomination $nomination) => TyreNominationSuggestion::settleAgainst($nomination));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hard' => 'integer',
            'medium' => 'integer',
            'soft' => 'integer',
            'source_type' => TyreNominationSource::class,
        ];
    }

    /**
     * Whether three C-numbers make a valid nomination: three compounds in
     * the range, the hard one the hardest (lowest number) and the soft one the softest.
     */
    public static function isValidSet(int $hard, int $medium, int $soft): bool
    {
        return $hard >= self::LowestCompound && $soft <= self::HighestCompound && $hard < $medium && $medium < $soft;
    }

    /**
     * The C-number OpenF1's compound name stands for this weekend, e.g. "C3"
     * for MEDIUM; null for the wet tyres and unknown names.
     */
    public function cNumberFor(string $compound): ?string
    {
        $number = match ($compound) {
            'HARD' => $this->hard,
            'MEDIUM' => $this->medium,
            'SOFT' => $this->soft,
            default => null,
        };

        return $number === null ? null : "C{$number}";
    }

    /**
     * @return BelongsTo<Round, $this>
     */
    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }
}
