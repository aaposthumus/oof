<?php

namespace App\Models;

use App\Enums\TyreSuggestionStatus;
use Database\Factories\TyreNominationSuggestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A round's tyre nomination as read from a Pirelli release, waiting to be
 * confirmed. It is never used as a nomination by itself, and never replaces one.
 */
#[Fillable(['round_id', 'pirelli_press_release_id', 'hard', 'medium', 'soft', 'status', 'decided_at'])]
class TyreNominationSuggestion extends Model
{
    /** @use HasFactory<TyreNominationSuggestionFactory> */
    use HasFactory;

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
            'status' => TyreSuggestionStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    /**
     * The round's open suggestions after it got this nomination: each now
     * matches it or differs from it.
     */
    public static function settleAgainst(TyreNomination $nomination): void
    {
        static::query()
            ->open()
            ->where('round_id', $nomination->round_id)
            ->get()
            ->each(fn (TyreNominationSuggestion $suggestion) => $suggestion->update([
                'status' => [$suggestion->hard, $suggestion->medium, $suggestion->soft] === [$nomination->hard, $nomination->medium, $nomination->soft]
                    ? TyreSuggestionStatus::Matched
                    : TyreSuggestionStatus::Differs,
            ]));
    }

    public function compounds(): string
    {
        return "C{$this->hard} / C{$this->medium} / C{$this->soft}";
    }

    /**
     * @param  Builder<TyreNominationSuggestion>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', array_map(fn (TyreSuggestionStatus $status) => $status->value, array_filter(TyreSuggestionStatus::cases(), fn (TyreSuggestionStatus $status) => $status->isOpen())));
    }

    /**
     * @return BelongsTo<Round, $this>
     */
    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }

    /**
     * @return BelongsTo<PirelliPressRelease, $this>
     */
    public function release(): BelongsTo
    {
        return $this->belongsTo(PirelliPressRelease::class, 'pirelli_press_release_id');
    }
}
