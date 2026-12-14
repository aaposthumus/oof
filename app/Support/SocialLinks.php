<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The social networks from config/oof.php that are switched on, in
 * configured order. Shared by the site footer and the holding page.
 */
class SocialLinks
{
    /**
     * @return list<array{key: string, label: string, url: string, handle: string}>
     */
    public static function enabled(): array
    {
        /** @var list<array{label: string, url: string, handle?: string, enabled: bool}> $links */
        $links = config('oof.social_links', []);

        return collect($links)
            ->filter(fn (array $link): bool => $link['enabled'])
            ->map(fn (array $link): array => [
                'key' => Str::slug($link['label']),
                'label' => $link['label'],
                'url' => $link['url'],
                'handle' => $link['handle'] ?? '',
            ])
            ->values()
            ->all();
    }
}
