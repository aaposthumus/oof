<?php

namespace Tests\Feature\Dev;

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
        $this->get(route('dev.curtain-teaser'))->assertNotFound();
    }

    public function test_locally_the_page_shows_the_four_flag_wavers_behind_the_curtain(): void
    {
        $this->app['env'] = 'local';
        $this->givenFlagWaverWithMask('silverstone');

        $response = $this->get(route('dev.curtain-teaser'))->assertOk();

        foreach (['bahrain', 'silverstone', 'americas', 'monaco'] as $circuit) {
            $response->assertSeeText(config("races.flag_waver.names.{$circuit}"));
        }

        $response->assertSee('/art/flag-waver-shadows/480/silverstone.webp?v=', false);
        $this->assertSame(4, substr_count($response->getContent(), '<div class="curtain-stage" data-curtain>'));
        $response->assertSeeText('No mask yet');
    }

    /**
     * A flag-waver source image plus its mask: a body with a raised flag.
     */
    private function givenFlagWaverWithMask(string $circuit): void
    {
        $source = $this->directory."/art/characters/flag-wavers/{$circuit}.png";
        $image = imagecreatetruecolor(200, 250);
        imagefilledrectangle($image, 0, 0, 199, 249, imagecolorallocate($image, 200, 180, 150));
        imagepng($image, $source);

        $mask = imagecreatetruecolor(200, 250);
        $white = imagecolorallocate($mask, 255, 255, 255);
        imagefilledrectangle($mask, 50, 100, 150, 249, $white);
        imagefilledrectangle($mask, 150, 20, 170, 99, $white);
        imagepng($mask, $this->directory.'/masks/test-model/'.sha1_file($source).'.png');
    }
}
