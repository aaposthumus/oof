<?php

namespace App\Models;

use App\Enums\HeadlineKind;
use App\Enums\HeadlineStatus;
use App\Support\Headlines\HeadlineMentions;
use Database\Factories\RaceHeadlineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The generated headline and intro of a race, for its preview or its
 * outcome (HeadlineWriter writes them, RaceStory decides whether a page
 * shows one). A hand edit wins over the generated text and is never
 * overwritten: a new generation only replaces the generated text. The
 * facts are the input Claude got. stamp_ids are the stamps the shown text
 * names, kept up to date on every save, so a page can hide the headline
 * while one of them is locked. tries keeps every try of the last
 * generation: what Claude wrote and why the check rejected it.
 *
 * The posting pipeline can take captionLine() as the first line of the
 * Monday race post (outcome) and the round preview post (preview).
 */
#[Fillable(['round_id', 'kind', 'status', 'generated_headline', 'generated_intro', 'edited_headline', 'edited_intro', 'facts', 'fingerprint', 'problems', 'tries', 'model', 'attempts', 'generated_at', 'published_at', 'edited_at', 'removed_at', 'notified_at'])]
class RaceHeadline extends Model
{
    /** @use HasFactory<RaceHeadlineFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => HeadlineKind::class,
            'status' => HeadlineStatus::class,
            'facts' => 'array',
            'stamp_ids' => 'array',
            'problems' => 'array',
            'tries' => 'array',
            'attempts' => 'integer',
            'generated_at' => 'datetime',
            'published_at' => 'datetime',
            'edited_at' => 'datetime',
            'removed_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $headline): void {
            $headline->stamp_ids = HeadlineMentions::stampIds(trim($headline->headline().' '.$headline->intro()));
        });
    }

    /**
     * @return BelongsTo<Round, $this>
     */
    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', HeadlineStatus::Published);
    }

    /**
     * The headline as shown: the hand edit when there is one.
     */
    public function headline(): ?string
    {
        return filled($this->edited_headline) ? $this->edited_headline : $this->generated_headline;
    }

    /**
     * The reasons each rejected try of the last generation failed, one line
     * per try: "Try 1: …".
     *
     * @return list<string>
     */
    public function rejections(): array
    {
        return collect($this->tries ?? [])
            ->map(fn (array $try, int $index): ?string => $try['problems'] === [] ? null : 'Try '.($index + 1).': '.implode(' ', $try['problems']))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * The intro as shown: the hand edit when there is one.
     */
    public function intro(): ?string
    {
        return filled($this->edited_intro) ? $this->edited_intro : $this->generated_intro;
    }

    public function isEdited(): bool
    {
        return filled($this->edited_headline) || filled($this->edited_intro);
    }

    /**
     * The first caption line for the race's posts: the shown headline of a
     * published headline, or null.
     */
    public function captionLine(): ?string
    {
        return $this->status === HeadlineStatus::Published ? $this->headline() : null;
    }
}
