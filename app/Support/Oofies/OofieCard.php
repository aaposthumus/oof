<?php

namespace App\Support\Oofies;

use App\Models\Achievement;
use Illuminate\Support\Collection;

/**
 * One Oofie on a season's Oofies page: its stamp (or lock), its winners
 * with what each won it for, and, for Most Collected, its winners grouped
 * per stamp they topped ("Fine Dining ×4" with its holders).
 *
 * A card is locked when nobody won it that season, or when the StampLocks
 * rule locks it (an archive season, not yet won in the current season);
 * a locked card shows no name, art, text or winners.
 */
class OofieCard
{
    public const string MOST_COLLECTED = 'most_collected';

    public const string LOCKED = 'locked';

    public const string NOT_AWARDED = 'not_awarded';

    public const string NOBODY = 'nobody';

    /**
     * @param  array<string, mixed>  $stamp  StampView::ofAchievement()
     * @param  Collection<int, OofieWinner>  $winners  In SeasonAwardDetail order
     */
    public function __construct(
        public readonly Achievement $achievement,
        public readonly array $stamp,
        public readonly Collection $winners,
        public readonly bool $locked,
    ) {}

    public function key(): string
    {
        return $this->achievement->key;
    }

    /**
     * Why a locked card is locked: not won yet in the current season (the
     * lock rule), a manual Oofie not awarded yet (Fastest Food), or nobody
     * won it that season. Null when it is open.
     *
     * @return self::LOCKED|self::NOT_AWARDED|self::NOBODY|null
     */
    public function lockReason(): ?string
    {
        return match (true) {
            ! $this->locked => null,
            $this->winners->isNotEmpty() => self::LOCKED,
            $this->achievement->is_manual => self::NOT_AWARDED,
            default => self::NOBODY,
        };
    }

    public function isGrouped(): bool
    {
        return $this->key() === self::MOST_COLLECTED;
    }

    /**
     * Most Collected: one group per stamp topped, highest count first, each
     * with every driver who shares it.
     *
     * @return Collection<int, array{label: string, winners: Collection<int, OofieWinner>}>
     */
    public function groups(): Collection
    {
        return $this->winners
            ->groupBy(fn (OofieWinner $winner): string => $winner->detail)
            ->map(fn (Collection $winners, string $label): array => ['label' => $label, 'winners' => $winners->values()])
            ->values();
    }
}
