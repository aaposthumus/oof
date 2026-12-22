<?php

namespace App\Support\Races;

use App\Models\Driver;

/**
 * Which file a driver's image comes from. The art sits in season folders,
 * characters/drivers/<season>/<driver>[--<pose>].png, each named for the
 * first season its images apply to, so a later livery never replaces an
 * earlier one. Every file (portrait and each pose) is looked up on its
 * own, for the page's season S: from the newest folder not later than S,
 * else (an image drawn later than S) from the earliest folder that has
 * it. The folders are read from the figure-boxes file (oof:figure-boxes),
 * never from the disk.
 */
class DriverArt
{
    /**
     * The image's name below characters/drivers ("2026/leclerc--victory"),
     * for the page's season (the current season when the page has none).
     * A driver without a nickname yet gets "no-nickname" (the placeholder);
     * an image in no folder gets the page's season folder, where it belongs.
     */
    public static function name(Driver $driver, ?int $season = null, ?string $pose = null): string
    {
        if (! PublicNickname::hasNickname($driver)) {
            return Artwork::NO_NICKNAME;
        }

        $file = str_replace('_', '-', (string) $driver->jolpica_driver_id).($pose === null ? '' : "--{$pose}");

        return self::resolve($file, $season ?? RaceCalendar::currentYear());
    }

    /**
     * The name of a file ("leclerc", "leclerc--victory") for a season.
     */
    public static function resolve(string $file, int $season): string
    {
        $folder = self::pick(app(FigureBoxes::class)->seasonsOf($file), $season) ?? $season;

        return "{$folder}/{$file}";
    }

    /**
     * The season folder to use for a page of the season, of the folders that
     * have the file: the newest not later than the season, else the earliest.
     *
     * @param  list<int>  $folders
     */
    public static function pick(array $folders, int $season): ?int
    {
        $earlier = array_filter($folders, fn (int $folder): bool => $folder <= $season);

        if ($earlier !== []) {
            return max($earlier);
        }

        return $folders === [] ? null : min($folders);
    }

    /**
     * The season folder in an image's name ("2026/leclerc": 2026), or null.
     */
    public static function seasonOf(string $name): ?int
    {
        return preg_match('/^(\d{4})\//', $name, $match) === 1 ? (int) $match[1] : null;
    }
}
