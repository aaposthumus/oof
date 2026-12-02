<?php

namespace App\Models;

use App\Enums\HistoricMomentStatus;
use App\Excavation\Stories\UnverifiedMomentNotPublishable;
use Database\Factories\HistoricMomentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A curated moment, ready to post about. Kept apart from candidates, which
 * are raw excavation output; a moment may also be written without one. It stays a draft until published.
 *
 * A person marks it verified after checking its title and story against the
 * facts; only a verified moment can be published. A story drafted by Claude
 * (StoryDrafter) records the model and time, and always starts unverified.
 * The draft notes are facts the editor supplies for Claude to use.
 */
#[Fillable(['moment_candidate_id', 'round_id', 'date', 'title', 'draft_notes', 'story', 'tags', 'era', 'status', 'is_verified', 'drafted_by_model', 'drafted_at'])]
class HistoricMoment extends Model
{
    /** @use HasFactory<HistoricMomentFactory> */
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
            'tags' => 'array',
            'status' => HistoricMomentStatus::class,
            'is_verified' => 'boolean',
            'drafted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $moment): void {
            if ($moment->status === HistoricMomentStatus::Published && ! $moment->is_verified) {
                throw new UnverifiedMomentNotPublishable("Historic moment [{$moment->id}] must be verified before it is published.");
            }
        });
    }

    /**
     * @return BelongsTo<MomentCandidate, $this>
     */
    public function momentCandidate(): BelongsTo
    {
        return $this->belongsTo(MomentCandidate::class);
    }

    /**
     * @return BelongsTo<Round, $this>
     */
    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }

    public function hasStory(): bool
    {
        return trim((string) $this->story) !== '';
    }

    /**
     * Whether something sensitive touches this moment: its candidate is
     * flagged, or its round has a sensitivity that was not dismissed.
     */
    public function isSensitive(): bool
    {
        return $this->sensitivityNote() !== null;
    }

    /**
     * Replace the title and story by a draft, back to an unverified draft,
     * recording which model wrote it and when.
     */
    public function saveDraftedStory(string $title, string $story, string $model): void
    {
        $this->update([
            'title' => $title,
            'story' => $story,
            'status' => HistoricMomentStatus::Draft,
            'is_verified' => false,
            'drafted_by_model' => $model,
            'drafted_at' => now(),
        ]);
    }

    /**
     * Whether nobody has worked on this moment yet: still a draft with an empty
     * story. Such a moment is safe to delete together with its candidate's
     * status change.
     */
    public function isUntouchedDraft(): bool
    {
        return $this->status === HistoricMomentStatus::Draft && ! $this->hasStory();
    }

    /**
     * The note to show a reviewer when this moment touches something
     * sensitive: the candidate's own note, else a sensitivity entry on the
     * round, preferring one that covers the whole round.
     */
    public function sensitivityNote(): ?string
    {
        $candidate = $this->momentCandidate;

        if ($candidate?->is_sensitive) {
            return $candidate->sensitivity_note ?: 'Marked sensitive, but no note was recorded.';
        }

        return MomentSensitivity::query()
            ->active()
            ->where('round_id', $this->round_id)
            ->orderByRaw('driver_id is null')
            ->value('note');
    }
}
