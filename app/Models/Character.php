<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\CharacterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A supporting character on the Cast page ("Also starring"): a presenter,
 * the Safety Car, a compound tyre or one of the extended cast. It shows from
 * its first appearance in a post (first_appeared_at, set by the posting
 * pipeline; until that exists, config cast.characters_shown_before_pipeline),
 * and its bio only once approved.
 */
#[Fillable(['key', 'name', 'role', 'kind', 'image', 'sort', 'bio', 'bio_approved', 'first_appeared_at'])]
class Character extends Model
{
    /** @use HasFactory<CharacterFactory> */
    use HasFactory;

    public const string KIND_PRESENTER = 'presenter';

    public const string KIND_SUPPORTING = 'supporting';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort' => 'integer',
            'bio_approved' => 'boolean',
            'first_appeared_at' => 'datetime',
        ];
    }

    /**
     * Characters that have appeared in a post (or, before the posting
     * pipeline exists, are configured to show), in their set order.
     *
     * @param  Builder<self>  $query
     */
    public function scopeShown(Builder $query, ?CarbonInterface $now = null): void
    {
        $query
            ->where(fn (Builder $query) => $query
                ->where('first_appeared_at', '<=', $now ?? now())
                ->orWhereIn('key', config('cast.characters_shown_before_pipeline')))
            ->orderBy('sort');
    }

    public function isPresenter(): bool
    {
        return $this->kind === self::KIND_PRESENTER;
    }

    /**
     * The bio, only once approved.
     */
    public function publicBio(): ?string
    {
        return $this->bio_approved && filled($this->bio) ? $this->bio : null;
    }
}
