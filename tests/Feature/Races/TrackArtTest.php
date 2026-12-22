<?php

namespace Tests\Feature\Races;

use App\Models\Circuit;
use App\Models\Round;
use App\Support\Races\Artwork;
use GdImage;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\BuildsRaceWeekends;
use Tests\TestCase;

/**
 * The track dioramas are served with their grey background removed
 * (Artwork::CUT_OUT). Fixtures are drawn in a scratch folder.
 */
class TrackArtTest extends TestCase
{
    use BuildsRaceWeekends;
    use LazilyRefreshDatabase;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2027);
        $this->root = storage_path('framework/testing/track-art-'.uniqid());
        config([
            'races.art_path' => "{$this->root}/art",
            'races.art_cache_path' => "{$this->root}/resized",
            'stamps.cache_path' => "{$this->root}/cutout",
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_a_track_is_served_with_a_transparent_background_and_its_source_is_unchanged(): void
    {
        $source = $this->art('dioramas/monza.png');
        $before = hash_file('sha1', $source);

        $served = $this->served('dioramas');

        $this->assertSame(127, $this->alphaAt($served, 2, 2));
        $this->assertSame(0, $this->alphaAt($served, 200, 250));
        $this->assertSame($before, hash_file('sha1', $source));
    }

    public function test_other_art_keeps_its_background(): void
    {
        $this->art('backdrops/monza.png');

        $this->assertSame(0, $this->alphaAt($this->served('backdrops'), 2, 2));
    }

    public function test_a_track_address_changes_with_the_removal_settings_and_the_source_but_not_the_mask_folder(): void
    {
        $source = $this->art('dioramas/monza.png');
        $round = Round::factory()->for(Circuit::factory()->state(['jolpica_circuit_id' => 'monza']))->create();
        $first = Artwork::diorama($round)->url(800);

        config(['stamps.background.mask.path' => '/another/release/stamp-masks']);
        $this->assertSame($first, Artwork::diorama($round)->url(800));

        config(['stamps.background.tolerance' => 20]);
        $second = Artwork::diorama($round)->url(800);
        $this->assertNotSame($first, $second);

        touch($source, filemtime($source) + 10);
        clearstatcache();
        $this->assertNotSame($second, Artwork::diorama($round)->url(800));
    }

    public function test_the_prebuild_command_cuts_out_and_resizes_every_track(): void
    {
        $this->art('dioramas/monza.png');
        $this->art('dioramas/spa.png', 300);

        $this->artisan('oof:tracks:prebuild')->expectsOutputToContain('2 track dioramas')->assertSuccessful();

        $this->assertCount(2, File::glob("{$this->root}/cutout/cutout/*.png"));
        $this->assertNotEmpty(File::glob("{$this->root}/resized/*.webp"));
    }

    public function test_the_prebuild_command_fails_without_tracks(): void
    {
        $this->artisan('oof:tracks:prebuild')->assertFailed();
    }

    /**
     * A grey 400 x 500 render with a dark block in the middle.
     */
    private function art(string $relative, int $blockWidth = 200): string
    {
        $image = imagecreatetruecolor(400, 500);
        imagefill($image, 0, 0, imagecolorallocate($image, 230, 227, 222));
        imagefilledrectangle($image, 100, 150, 100 + $blockWidth - 1, 350, imagecolorallocate($image, 40, 36, 32));

        $path = "{$this->root}/art/{$relative}";
        File::ensureDirectoryExists(dirname($path));
        imagepng($image, $path);

        return $path;
    }

    private function served(string $kind): GdImage
    {
        $response = $this->get(route('art.show', ['kind' => $kind, 'width' => 480, 'name' => 'monza']))->assertOk();

        return imagecreatefromwebp($response->baseResponse->getFile()->getPathname());
    }

    private function alphaAt(GdImage $image, int $x, int $y): int
    {
        return (imagecolorat($image, $x, $y) >> 24) & 0x7F;
    }
}
