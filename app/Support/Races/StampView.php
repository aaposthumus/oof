<?php

namespace App\Support\Races;

use App\Achievements\Stamps\StampArt;
use App\Enums\AchievementShelf;
use App\Enums\AchievementTier;
use App\Models\Achievement;
use App\Models\AchievementAward;

/**
 * A stamp as the public pages hand it to <x-stamp>: name, tier, shelf, art
 * (served only for unlocked stamps), description (the visitor text of
 * stamps.descriptions where the catalogue's is a rule, else the
 * catalogue's); or a lock (no name, no art, no description).
 */
class StampView
{
    public function __construct(private readonly StampArt $art) {}

    /**
     * @return array{key: string, name: string, tier: string|null, shelf: string, locked: bool, image: string|null, srcset: string|null, description: string|null}
     */
    public function of(AchievementAward $award, bool $locked): array
    {
        return $this->ofAchievement($award->achievement, $award->tier, $award->shelf, $locked);
    }

    /**
     * A stamp by its achievement, with the tier and shelf it has in a season
     * (an award's snapshot, or the catalogue's for a stamp nobody earned).
     *
     * @return array{key: string, name: string, tier: string|null, shelf: string, locked: bool, image: string|null, srcset: string|null, description: string|null}
     */
    public function ofAchievement(Achievement $achievement, ?AchievementTier $tier, AchievementShelf $shelf, bool $locked): array
    {
        $source = $locked ? null : $this->art->pathFor($achievement);
        $hasArt = $source !== null;
        $version = $hasArt ? $this->art->version($source) : null;
        $url = fn (int $width): string => route('stamps.public', ['achievement' => $achievement->key, 'width' => $width, 'v' => $version]);

        return [
            'key' => $achievement->key,
            'name' => $achievement->name,
            'tier' => $tier?->value,
            'shelf' => $shelf->value,
            'locked' => $locked,
            'image' => $hasArt ? $url(480) : null,
            'srcset' => $hasArt ? $url(240).' 240w, '.$url(480).' 480w, '.$url(800).' 800w' : null,
            'description' => $locked ? null : (config("stamps.descriptions.{$achievement->key}") ?? $achievement->description),
        ];
    }
}
