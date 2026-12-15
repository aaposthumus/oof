<?php

namespace App\Support\Races;

use App\Models\Circuit;
use App\Models\Driver;
use App\Models\Round;
use App\Models\Team;

/**
 * Where each image of the Races pages is looked up, by the name of its
 * circuit, driver or team (config races.art_path, documented there). The
 * stamp art is not here: it comes from StampArt.
 */
class Artwork
{
    /**
     * The folders an image may be served from.
     */
    public const array KINDS = ['backdrops', 'dioramas', 'flag-wavers', 'headshots'];

    public static function backdrop(Round $round): ArtImage
    {
        return self::image('backdrops', self::circuitName($round->circuit), 'circuit backdrop · '.TrackTime::place($round), TrackTime::place($round).' circuit backdrop');
    }

    public static function diorama(Round $round): ArtImage
    {
        return self::image('dioramas', self::circuitName($round->circuit), 'track diorama · '.TrackTime::place($round), TrackTime::place($round).' track diorama');
    }

    public static function flagWaver(Round $round): ArtImage
    {
        return self::image('flag-wavers', self::circuitName($round->circuit), 'flag-waver · '.TrackTime::place($round), 'The '.TrackTime::place($round).' flag-waver');
    }

    public static function flagOnPole(Round $round): ArtImage
    {
        return self::image('flag-wavers', self::circuitName($round->circuit).'--flag', 'flag on its pole · '.TrackTime::place($round), '');
    }

    public static function driverHeadshot(Driver $driver): ArtImage
    {
        return self::image('headshots', str_replace('_', '-', $driver->jolpica_driver_id), 'headshot', '');
    }

    public static function teamHeadshot(?Team $team): ArtImage
    {
        return self::image('headshots', 'team--'.str_replace('_', '-', $team->slug ?? 'unknown'), 'team', '');
    }

    public static function safetyCarHeadshot(): ArtImage
    {
        return self::image('headshots', 'safety-car', 'Safety Car', '');
    }

    public static function sourcePath(string $kind, string $name): string
    {
        return rtrim((string) config('races.art_path'), '/')."/{$kind}/{$name}.png";
    }

    private static function circuitName(?Circuit $circuit): string
    {
        return str_replace('_', '-', $circuit->jolpica_circuit_id ?? 'unknown');
    }

    private static function image(string $kind, string $name, string $label, string $alt): ArtImage
    {
        $path = self::sourcePath($kind, $name);
        $version = is_file($path) ? substr(sha1(filemtime($path).':'.filesize($path)), 0, 10) : null;

        return new ArtImage($kind, $name, $label, $alt, $version);
    }
}
