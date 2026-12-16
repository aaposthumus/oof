<?php

namespace Tests\Feature\Dev;

use App\Http\Controllers\Dev\CurtainTeaserController;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CurtainTeaserTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = storage_path('framework/testing/curtain-teaser-'.uniqid());
        File::ensureDirectoryExists($this->directory.'/art/characters/flag-wavers');
        File::ensureDirectoryExists($this->directory.'/masks/test-model');
        config([
            'races.art_path' => $this->directory.'/art',
            'races.art_cache_path' => $this->directory.'/cache',
            'stamps.background.mask.path' => $this->directory.'/masks',
            'stamps.background.mask.model' => 'test-model',
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_the_test_page_is_not_reachable_outside_local(): void
    {
        $this->givenFlagWaverWithMask('silverstone');

        $this->get(route('dev.curtain-teaser'))->assertNotFound();
        $this->get(route('dev.curtain-teaser.mask', ['circuit' => 'silverstone']))->assertNotFound();
    }

    public function test_locally_the_page_shows_the_four_flag_wavers_and_flags_a_missing_mask(): void
    {
        $this->app['env'] = 'local';
        $this->givenFlagWaverWithMask('silverstone');

        $this->get(route('dev.curtain-teaser'))
            ->assertOk()
            ->assertSeeText(config('races.flag_waver.names.bahrain'))
            ->assertSeeText(config('races.flag_waver.names.silverstone'))
            ->assertSeeText(config('races.flag_waver.names.americas'))
            ->assertSeeText(config('races.flag_waver.names.monaco'))
            ->assertSee(route('dev.curtain-teaser.mask', ['circuit' => 'silverstone']), false)
            ->assertSeeText('No mask yet');
    }

    public function test_locally_the_mask_is_served_and_a_missing_one_is_not_found(): void
    {
        $this->app['env'] = 'local';
        $this->givenFlagWaverWithMask('silverstone');

        $this->get(route('dev.curtain-teaser.mask', ['circuit' => 'silverstone']))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->get(route('dev.curtain-teaser.mask', ['circuit' => 'monaco']))->assertNotFound();
    }

    public function test_the_flag_position_is_the_middle_of_the_highest_part_of_the_outline(): void
    {
        $this->givenFlagWaverWithMask('silverstone', flagLeft: 150, flagRight: 170);

        $this->assertEqualsWithDelta(0.8, CurtainTeaserController::flagX('silverstone'), 0.02);
        $this->assertSame(0.5, CurtainTeaserController::flagX('monaco'));
    }

    /**
     * A flag-waver source image plus its mask: a body in the middle and a
     * flag sticking up between flagLeft and flagRight (of 200 px wide).
     */
    private function givenFlagWaverWithMask(string $circuit, int $flagLeft = 150, int $flagRight = 170): void
    {
        $source = $this->directory."/art/characters/flag-wavers/{$circuit}.png";
        $image = imagecreatetruecolor(200, 250);
        imagefilledrectangle($image, 0, 0, 199, 249, imagecolorallocate($image, 200, 180, 150));
        imagepng($image, $source);

        $mask = imagecreatetruecolor(200, 250);
        $white = imagecolorallocate($mask, 255, 255, 255);
        imagefilledrectangle($mask, 50, 100, 150, 249, $white);
        imagefilledrectangle($mask, $flagLeft, 20, $flagRight, 99, $white);
        imagepng($mask, $this->directory.'/masks/test-model/'.sha1_file($source).'.png');
    }
}
