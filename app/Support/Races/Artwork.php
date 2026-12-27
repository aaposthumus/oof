<?php

namespace App\Support\Races;

use App\Models\Character;
use App\Models\Driver;
use App\Models\Round;
use App\Models\SeasonTeam;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Where each image of the Races and Cast pages is looked up, by the name of its
 * circuit, driver, team or character (config races.art_path, documented there). The
 * stamp art is not here: it comes from StampArt.
 */
class Artwork
{
    /**
     * The kinds an image may be served as => their folder below the art folder.
     */
    public const array FOLDERS = [
        'backdrops' => 'backdrops',
        'dioramas' => 'dioramas',
        'flag-wavers' => 'characters/flag-wavers',
        'headshots' => 'headshots',
        'drivers' => 'characters/drivers',
        'driver-headshots' => 'characters/drivers',
        'presenters' => 'characters/presenters',
        'extended-cast' => 'characters/extended-cast',
    ];

    /**
     * The kinds an image may be served as.
     */
    public const array KINDS = ['backdrops', 'dioramas', 'flag-wavers', 'flag-waver-shadows', 'headshots', 'drivers', 'driver-headshots', 'presenters', 'extended-cast'];

    /**
     * The kinds served with their background made transparent, as the stamp
     * art is (App\Achievements\Stamps\BackgroundRemoval): the track
     * dioramas, rendered on grey. The sources are never changed.
     */
    public const array CUT_OUT = ['dioramas'];

    /**
     * A flag-waver's outline for the closed curtain: the object mask of its
     * image (white = the figure), made by bin/stamp-masks.py and stored
     * like the stamp masks (config stamps.background.mask), by the SHA-1
     * of the image.
     */
    public const string FLAG_WAVER_SHADOWS = 'flag-waver-shadows';

    /**
     * A driver's round headshot: cut from his identity portrait
     * (characters/drivers/<season>/<driver>.png) around the head and helmet.
     */
    public const string DRIVER_HEADSHOTS = 'driver-headshots';

    /**
     * A driver's other poses, beside the identity portrait:
     * characters/drivers/<season>/<driver>--<pose>.png, for the posting pipeline.
     */
    public const array DRIVER_POSES = ['victory', 'shocked', 'shrug', 'sheepish', 'birthday'];

    /**
     * The file name of a driver without a nickname yet: never drawn, so he
     * shows the placeholder.
     */
    public const string NO_NICKNAME = 'no-nickname';

    public static function backdrop(Round $round): ArtImage
    {
        return self::image('backdrops', self::circuitName($round->circuit?->jolpica_circuit_id), 'circuit backdrop · '.TrackTime::place($round), TrackTime::place($round).' circuit backdrop');
    }

    public static function diorama(Round $round): ArtImage
    {
        return self::image('dioramas', self::circuitName($round->circuit?->jolpica_circuit_id), 'track diorama · '.TrackTime::place($round), TrackTime::place($round).' track diorama');
    }

    public static function flagWaver(Round $round): ArtImage
    {
        return self::image('flag-wavers', self::circuitName($round->circuit?->jolpica_circuit_id), 'flag-waver · '.TrackTime::place($round), 'The '.TrackTime::place($round).' flag-waver');
    }

    /**
     * A circuit's flag-waver by its Jolpica circuitId, without a round.
     */
    public static function flagWaverOf(string $circuitId): ArtImage
    {
        $name = self::circuitName($circuitId);

        return self::image('flag-wavers', $name, "flag-waver · {$name}", '');
    }

    /**
     * The flag-waver's outline, for its shadow on the closed curtain.
     */
    public static function flagWaverShadow(Round $round): ArtImage
    {
        return self::flagWaverShadowOf($round->circuit->jolpica_circuit_id ?? 'unknown');
    }

    public static function flagWaverShadowOf(string $circuitId): ArtImage
    {
        return self::image(self::FLAG_WAVER_SHADOWS, self::circuitName($circuitId), 'flag-waver shadow', '');
    }

    /**
     * His round headshot in a season (null: the current season), cut from
     * his identity portrait. A driver without a nickname yet gets the
     * placeholder, so neither the image path nor its file name gives his
     * real name away.
     */
    public static function driverHeadshot(Driver $driver, ?int $season = null): ArtImage
    {
        return self::image(self::DRIVER_HEADSHOTS, DriverArt::name($driver, $season), 'headshot', '');
    }

    /**
     * The driver's identity portrait in a season (his full character, in
     * his car), for the Cast and driver pages.
     */
    public static function driverCharacter(Driver $driver, string $label, ?int $season = null): ArtImage
    {
        return self::image('drivers', DriverArt::name($driver, $season), "character · {$label}", '');
    }

    /**
     * One of the driver's other poses (DRIVER_POSES) in a season, by its
     * file name <driver>--<pose>.png beside the identity portrait.
     */
    public static function driverPose(Driver $driver, string $pose, ?int $season = null): ArtImage
    {
        if (! in_array($pose, self::DRIVER_POSES, true)) {
            throw new InvalidArgumentException("Unknown pose [{$pose}]: use ".implode(', ', self::DRIVER_POSES).'.');
        }

        return self::image('drivers', DriverArt::name($driver, $season, $pose), "{$pose} · ".PublicNickname::for($driver), '');
    }

    /**
     * A supporting character's image (characters.image is "<kind>/<name>").
     */
    public static function character(Character $character): ArtImage
    {
        [$kind, $name] = array_pad(explode('/', (string) $character->image, 2), 2, $character->key);

        if (! in_array($kind, self::KINDS, true)) {
            [$kind, $name] = ['extended-cast', $character->key];
        }

        return self::image($kind, $name, $character->name, $character->name);
    }

    /**
     * A team's headshot, named by its pun name of that season: a real team
     * name never appears in an image path.
     */
    public static function teamHeadshot(?SeasonTeam $seasonTeam): ArtImage
    {
        return self::image('headshots', 'team--'.(Str::slug((string) $seasonTeam?->pun_name) ?: 'unknown'), 'team', '');
    }

    public static function safetyCarHeadshot(): ArtImage
    {
        return self::image('headshots', 'safety-car', 'Safety Car', '');
    }

    public static function sourcePath(string $kind, string $name): string
    {
        if ($kind === self::FLAG_WAVER_SHADOWS) {
            return self::flagWaverMaskPath($name);
        }

        return rtrim((string) config('races.art_path'), '/').'/'.self::folder($kind)."/{$name}.png";
    }

    public static function folder(string $kind): string
    {
        return self::FOLDERS[$kind] ?? $kind;
    }

    /**
     * Where the mask of a flag-waver's image is (or would be).
     */
    private static function flagWaverMaskPath(string $name): string
    {
        $image = self::sourcePath('flag-wavers', $name);
        $masks = rtrim((string) config('stamps.background.mask.path'), '/').'/'.config('stamps.background.mask.model');

        return $masks.'/'.(is_file($image) ? sha1_file($image) : 'missing-'.$name).'.png';
    }

    /**
     * A circuit's file name: its Jolpica circuitId in kebab case, unless
     * config races.art_circuit_names gives it another.
     */
    public static function circuitName(?string $circuitId): string
    {
        $circuitId ??= 'unknown';

        return config("races.art_circuit_names.{$circuitId}") ?? str_replace('_', '-', $circuitId);
    }

    private static function image(string $kind, string $name, string $label, string $alt): ArtImage
    {
        $path = self::sourcePath($kind, $name);

        return new ArtImage($kind, $name, $label, $alt, is_file($path) ? self::version($kind, $path) : null);
    }

    /**
     * The version in an image's address: it changes with the source and, for
     * a track, whose background is removed when served (CUT_OUT), with the
     * removal settings, since a browser keeps the address for good. The
     * per-file lists and the mask folder's absolute path (which differs per
     * release) stay out of it.
     */
    private static function version(string $kind, string $path): string
    {
        $parts = [filemtime($path), filesize($path)];

        if (in_array($kind, self::CUT_OUT, true)) {
            $settings = array_diff_key((array) config('stamps.background'), ['keep_enclosed' => true]);
            $settings['mask'] = array_diff_key((array) ($settings['mask'] ?? []), ['files' => true, 'path' => true]);
            $parts[] = json_encode($settings);
        }

        return substr(sha1(implode(':', $parts)), 0, 10);
    }
}
