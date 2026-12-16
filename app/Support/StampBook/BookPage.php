<?php

namespace App\Support\StampBook;

use App\Enums\AchievementShelf;
use App\Enums\AchievementTier;
use Illuminate\Support\Collection;

/**
 * One page of the Stamp Book: part of one section (Glory, OOF or the
 * Safety Car), its spots grouped by tier, a group marked "continued" when
 * its tier started on an earlier page.
 */
class BookPage
{
    /**
     * @param  Collection<int, array{tier: AchievementTier|null, continued: bool, spots: Collection<int, BookSpot>}>  $groups
     */
    public function __construct(
        public readonly int $number,
        public readonly AchievementShelf $section,
        public readonly bool $isFirstOfSection,
        public readonly Collection $groups,
    ) {}

    public function title(): string
    {
        return match ($this->section) {
            AchievementShelf::SafetyCar => 'The Safety Car',
            default => $this->section->label(),
        };
    }

    /**
     * "Bronze", "Bronze, continued", or "No tiers" on the Safety Car's page.
     *
     * @param  array{tier: AchievementTier|null, continued: bool, spots: Collection<int, BookSpot>}  $group
     */
    public static function groupLabel(array $group): string
    {
        return ($group['tier']?->label() ?? 'No tiers').($group['continued'] ? ', continued' : '');
    }
}
