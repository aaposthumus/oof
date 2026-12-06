<?php

namespace App\Models;

use App\Enums\ClassicStatus;
use Carbon\CarbonInterface;
use Database\Factories\ClassicRaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

/**
 * A historic race as material for OOF Classics, the off-season series of one
 * race per post: its Classics score (see ClassicsScorer), the awards it
 * produced by tier, and whether it was picked for a post or used in one.
 * The score is rebuilt by oof:classics:score; the status is never touched by
 * a rebuild. A race is picked at most once.
 *
 * Which races may be offered is decided when they are listed (eligible()),
 * so an exclusion or a new sensitivity takes effect at once.
 */
#[Fillable(['round_id', 'score', 'candidate_score', 'award_score', 'candidate_count', 'bronze_awards', 'silver_awards', 'gold_awards', 'platinum_awards', 'untiered_awards', 'scored_at', 'status', 'picked_at', 'picked_by', 'used_on'])]
class ClassicRace extends Model
{
    /** @use HasFactory<ClassicRaceFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'candidate_score' => 'decimal:2',
            'award_score' => 'decimal:2',
            'candidate_count' => 'integer',
            'bronze_awards' => 'integer',
            'silver_awards' => 'integer',
            'gold_awards' => 'integer',
            'platinum_awards' => 'integer',
            'untiered_awards' => 'integer',
            'scored_at' => 'datetime',
            'status' => ClassicStatus::class,
            'picked_at' => 'datetime',
            'used_on' => 'date',
        ];
    }

    /**
     * Races that may be offered for Classics: of a season before the current
     * year, not excluded by hand, and not on a sensitive or blocked weekend
     * (any sensitivity of the round that is not a dismissed proposal).
     *
     * @param  Builder<self>  $query
     */
    public function scopeEligible(Builder $query): void
    {
        $query->whereHas('round', fn (Builder $round) => $round
            ->where('is_excluded_from_classics', false)
            ->whereHas('season', fn (Builder $season) => $season->where('year', '<', now()->year))
            ->whereDoesntHave('momentSensitivities', fn (Builder $sensitivity) => $sensitivity->active()));
    }

    /**
     * Races of a decade, by the year of their season: 1980 for the 1980s.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInDecade(Builder $query, int $decade): void
    {
        $query->whereHas('round.season', fn (Builder $season) => $season->whereBetween('year', [$decade, $decade + 9]));
    }

    /**
     * Why the race may not be offered, or null when it may.
     */
    public function exclusionReason(): ?string
    {
        $this->loadMissing('round.season');

        return match (true) {
            $this->round->season->year >= now()->year => 'Its season is of the current year.',
            $this->round->is_excluded_from_classics => 'Excluded from Classics by hand.',
            $this->round->momentSensitivities()->active()->exists() => 'Its weekend is sensitive.',
            default => null,
        };
    }

    public function isAvailable(): bool
    {
        return $this->status === null;
    }

    /**
     * Pick it for a coming post. Refused when it was picked or used before,
     * also when another request picked it a moment ago.
     *
     * @throws InvalidArgumentException
     */
    public function pick(User $user): void
    {
        $picked = self::query()
            ->whereKey($this->getKey())
            ->whereNull('status')
            ->update(['status' => ClassicStatus::Picked, 'picked_at' => now(), 'picked_by' => $user->id, 'updated_at' => now()]);

        if ($picked === 0) {
            throw new InvalidArgumentException("{$this->raceTitle()} was already picked for Classics.");
        }

        $this->refresh();
    }

    /**
     * Record that the post about it went out. Only a picked race can be used.
     *
     * @throws InvalidArgumentException
     */
    public function markUsed(CarbonInterface $usedOn): void
    {
        if ($this->status !== ClassicStatus::Picked) {
            throw new InvalidArgumentException("{$this->raceTitle()} must be picked before it is used.");
        }

        $this->update(['status' => ClassicStatus::Used, 'used_on' => $usedOn->toDateString()]);
    }

    /**
     * Put a picked race back among the available ones. A used race stays used.
     *
     * @throws InvalidArgumentException
     */
    public function unpick(): void
    {
        if ($this->status !== ClassicStatus::Picked) {
            throw new InvalidArgumentException("Only a picked race can be put back; {$this->raceTitle()} is not picked.");
        }

        $this->update(['status' => null, 'picked_at' => null, 'picked_by' => null]);
    }

    /**
     * "1976 Japanese Grand Prix".
     */
    public function raceTitle(): string
    {
        $this->loadMissing('round.season');

        return "{$this->round->season->year} {$this->round->name}";
    }

    /**
     * Awards by tier as shown: "3 Bronze · 1 Gold", tiers without awards left out.
     */
    public function tierSummary(): string
    {
        return collect([
            'Platinum' => $this->platinum_awards,
            'Gold' => $this->gold_awards,
            'Silver' => $this->silver_awards,
            'Bronze' => $this->bronze_awards,
            'Untiered' => $this->untiered_awards,
        ])->filter()->map(fn (int $count, string $tier) => "{$count} {$tier}")->implode(' · ');
    }

    public function awardCount(): int
    {
        return $this->bronze_awards + $this->silver_awards + $this->gold_awards + $this->platinum_awards + $this->untiered_awards;
    }

    /**
     * @return BelongsTo<Round, $this>
     */
    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function picker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'picked_by');
    }

    /**
     * Every candidate of the race's round.
     *
     * @return HasMany<MomentCandidate, $this>
     */
    public function candidates(): HasMany
    {
        return $this->hasMany(MomentCandidate::class, 'round_id', 'round_id');
    }

    /**
     * Every award of the race's round, of each session and of the weekend.
     *
     * @return HasMany<AchievementAward, $this>
     */
    public function awards(): HasMany
    {
        return $this->hasMany(AchievementAward::class, 'round_id', 'round_id');
    }
}
