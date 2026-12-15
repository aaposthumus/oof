<?php

namespace App\Support\Races;

use App\Achievements\Stamps\StampArt;
use App\Models\AchievementAward;

/**
 * A stamp as the public pages hand it to <x-stamp>: name, tier, shelf, art
 * (served only for unlocked stamps), description; or a lock (no name, no
 * art, no description).
 */
class StampView
{
    public function __construct(private readonly StampArt $art) {}

    /**
     * @return array{key: string, name: string, tier: string|null, shelf: string, locked: bool, image: string|null, srcset: string|null, description: string|null}
     */
    public function of(AchievementAward $award, bool $locked): array
    {
        $achievement = $award->achievement;
        $hasArt = ! $locked && $this->art->pathFor($achievement) !== null;
        $url = fn (int $width): string => route('stamps.public', ['achievement' => $achievement->key, 'width' => $width]);

        return [
            'key' => $achievement->key,
            'name' => $achievement->name,
            'tier' => $award->tier?->value,
            'shelf' => $award->shelf->value,
            'locked' => $locked,
            'image' => $hasArt ? $url(480) : null,
            'srcset' => $hasArt ? $url(240).' 240w, '.$url(480).' 480w, '.$url(800).' 800w' : null,
            'description' => $locked ? null : $achievement->description,
        ];
    }
}
