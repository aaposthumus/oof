<?php

namespace Tests\Feature\Console\Commands;

use App\Support\Races\FigureBoxes;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class OofFigureBoxesTest extends TestCase
{
    private string $artDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artDirectory = storage_path('framework/testing/figure-boxes-'.uniqid());
        File::ensureDirectoryExists($this->artDirectory.'/characters/drivers');
        config(['races.art_path' => $this->artDirectory, 'races.figure_boxes_path' => $this->artDirectory.'/figure-boxes.json']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->artDirectory);

        parent::tearDown();
    }

    public function test_measures_every_driver_image_into_the_boxes_file_without_touching_the_images(): void
    {
        $portrait = $this->image('leclerc', left: 200);
        $this->image('leclerc--victory', left: 300);
        $before = sha1_file($portrait);

        $this->artisan('oof:figure-boxes')->assertSuccessful();

        $entries = json_decode(File::get($this->artDirectory.'/figure-boxes.json'), true);
        $this->assertSame(['characters/drivers/leclerc--victory.png', 'characters/drivers/leclerc.png'], array_keys($entries));
        $this->assertSame($before, $entries['characters/drivers/leclerc.png']['sha1']);
        $this->assertSame($before, sha1_file($portrait), 'the image is only read');
        $this->assertSame([1000, 1000], [$entries['characters/drivers/leclerc.png']['width'], $entries['characters/drivers/leclerc.png']['height']]);
        $this->assertEqualsWithDelta([200, 300, 799, 849], $entries['characters/drivers/leclerc.png']['box'], 4);
        $this->assertEqualsWithDelta(300, $entries['characters/drivers/leclerc--victory.png']['box'][0], 4);
    }

    public function test_check_passes_for_current_boxes_and_fails_for_a_changed_or_new_image(): void
    {
        $this->image('leclerc', left: 200);
        $this->artisan('oof:figure-boxes')->assertSuccessful();

        $this->artisan('oof:figure-boxes --check')->assertSuccessful()->expectsOutputToContain('All 1 driver images have a current figure box.');

        $this->image('leclerc', left: 250);
        $this->image('norris', left: 200);
        $this->app->forgetInstance(FigureBoxes::class);

        $this->artisan('oof:figure-boxes --check')
            ->assertFailed()
            ->expectsOutputToContain('2 of 2 images have no current figure box');

        $this->assertCount(1, json_decode(File::get($this->artDirectory.'/figure-boxes.json'), true), '--check writes nothing');
    }

    public function test_measures_only_changed_images_and_drops_the_boxes_of_removed_ones(): void
    {
        $this->image('leclerc', left: 200);
        $this->image('norris', left: 200);
        $this->artisan('oof:figure-boxes')->assertSuccessful();

        File::delete($this->artDirectory.'/characters/drivers/norris.png');
        $this->image('leclerc', left: 260);
        $this->app->forgetInstance(FigureBoxes::class);

        $this->artisan('oof:figure-boxes')->assertSuccessful()->expectsOutputToContain('1 of 1 images measured, 1 gone');

        $entries = json_decode(File::get($this->artDirectory.'/figure-boxes.json'), true);
        $this->assertSame(['characters/drivers/leclerc.png'], array_keys($entries));
        $this->assertEqualsWithDelta(260, $entries['characters/drivers/leclerc.png']['box'][0], 4);
    }

    /**
     * A white square with a coloured block from (left, 300) to (left + 599, 849).
     */
    private function image(string $name, int $left): string
    {
        $image = imagecreatetruecolor(1000, 1000);
        imagefill($image, 0, 0, imagecolorallocate($image, 254, 254, 254));
        imagefilledrectangle($image, $left, 300, $left + 599, 849, imagecolorallocate($image, 40, 90, 200));

        $path = $this->artDirectory."/characters/drivers/{$name}.png";
        imagepng($image, $path);

        return $path;
    }
}
