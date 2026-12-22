<?php

namespace Tests\Feature\Cast;

use App\Models\Driver;
use App\Models\DriverNickname;
use App\Support\Races\Artwork;
use App\Support\Races\DriverArt;
use App\Support\Races\FigureBoxes;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

class DriverArtSeasonsTest extends TestCase
{
    use BuildsCast;
    use LazilyRefreshDatabase;

    private string $artDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible();
        $this->travelTo('2027-01-10 12:00:00');
        $this->artDirectory = storage_path('framework/testing/driver-art-seasons-'.uniqid());
        File::ensureDirectoryExists($this->artDirectory.'/characters/drivers');
        config([
            'races.art_path' => $this->artDirectory,
            'races.art_cache_path' => $this->artDirectory.'/cache',
            'races.figure_boxes_path' => $this->artDirectory.'/figure-boxes.json',
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->artDirectory);

        parent::tearDown();
    }

    public function test_a_season_with_its_own_folder_uses_that_folder(): void
    {
        $driver = $this->drawn('leclerc', ['2026/leclerc', '2027/leclerc']);

        $this->assertSame('2027/leclerc', Artwork::driverCharacter($driver, 'LeClutch', 2027)->name);
        $this->assertSame('2026/leclerc', Artwork::driverCharacter($driver, 'LeClutch', 2026)->name);
    }

    public function test_a_season_without_its_own_folder_uses_the_newest_earlier_one(): void
    {
        $driver = $this->drawn('leclerc', ['2024/leclerc', '2026/leclerc']);

        $this->assertSame('2026/leclerc', Artwork::driverCharacter($driver, 'LeClutch', 2027)->name);
        $this->assertSame('2024/leclerc', Artwork::driverCharacter($driver, 'LeClutch', 2025)->name);
    }

    public function test_a_season_before_every_folder_uses_the_earliest_one(): void
    {
        $driver = $this->drawn('ricciardo', ['2024/ricciardo', '2026/ricciardo']);

        $this->assertSame('2024/ricciardo', Artwork::driverCharacter($driver, 'HoneyBadger', 2023)->name);
        $this->assertTrue(Artwork::driverCharacter($driver, 'HoneyBadger', 2023)->exists());
    }

    public function test_a_later_folder_is_never_used_for_an_earlier_season(): void
    {
        $driver = $this->drawn('leclerc', ['2026/leclerc', '2027/leclerc', '2026/leclerc--victory', '2027/leclerc--victory']);

        $this->assertSame('2026/leclerc', Artwork::driverCharacter($driver, 'LeClutch', 2026)->name);
        $this->assertSame('2026/leclerc', Artwork::driverHeadshot($driver, 2026)->name);
        $this->assertSame('2026/leclerc--victory', Artwork::driverPose($driver, 'victory', 2026)->name);
    }

    public function test_each_file_falls_back_on_its_own(): void
    {
        $driver = $this->drawn('leclerc', ['2026/leclerc', '2026/leclerc--victory', '2026/leclerc--shrug', '2027/leclerc', '2027/leclerc--shrug']);

        $this->assertSame('2027/leclerc', Artwork::driverCharacter($driver, 'LeClutch', 2027)->name);
        $this->assertSame('2027/leclerc', Artwork::driverHeadshot($driver, 2027)->name);
        $this->assertSame('2027/leclerc--shrug', Artwork::driverPose($driver, 'shrug', 2027)->name);
        $this->assertSame('2026/leclerc--victory', Artwork::driverPose($driver, 'victory', 2027)->name);
        $this->assertTrue(Artwork::driverPose($driver, 'victory', 2027)->exists());
    }

    public function test_the_rule_on_its_own(): void
    {
        $this->assertSame(2027, DriverArt::pick([2026, 2027], 2027));
        $this->assertSame(2026, DriverArt::pick([2026, 2027], 2026));
        $this->assertSame(2026, DriverArt::pick([2024, 2026], 2028));
        $this->assertSame(2024, DriverArt::pick([2026, 2024], 2023));
        $this->assertNull(DriverArt::pick([], 2026));
    }

    public function test_without_a_season_the_current_season_is_used(): void
    {
        $driver = $this->drawn('leclerc', ['2026/leclerc', '2027/leclerc', '2028/leclerc']);

        $this->assertSame('2027/leclerc', Artwork::driverHeadshot($driver)->name);
    }

    public function test_the_folders_come_from_the_figure_boxes_file_not_the_disk(): void
    {
        $driver = $this->drawn('leclerc', ['2026/leclerc']);
        $this->image('2027/leclerc');

        $this->assertSame('2026/leclerc', Artwork::driverCharacter($driver, 'LeClutch', 2027)->name, 'not measured yet');

        $this->artisan('oof:figure-boxes')->assertSuccessful();

        $this->assertSame('2027/leclerc', Artwork::driverCharacter($driver, 'LeClutch', 2027)->name);
    }

    public function test_an_image_in_no_folder_shows_the_placeholder_for_the_pages_season(): void
    {
        $driver = $this->drawn('leclerc', []);

        $image = Artwork::driverCharacter($driver, 'LeClutch', 2026);

        $this->assertFalse($image->exists());
        $this->assertSame('characters/drivers/2026/leclerc.png', $image->relativePath());
    }

    public function test_each_season_of_the_driver_page_shows_that_seasons_livery(): void
    {
        $this->drawn('leclerc', ['2026/leclerc', '2027/leclerc']);
        $driver = Driver::query()->where('jolpica_driver_id', 'leclerc')->sole();
        $this->seat($driver, $this->team(2026, 'ferrari'), 16);
        $this->seat($driver, $this->team(2027, 'ferrari'), 16);

        $this->get('/cast/leclutch/2026')
            ->assertOk()
            ->assertSee('/art/drivers/800/2026/leclerc.webp?v=', false)
            ->assertDontSee('/2027/leclerc.webp', false);
        $this->get('/cast/leclutch/2027')
            ->assertOk()
            ->assertSee('/art/drivers/800/2027/leclerc.webp?v=', false)
            ->assertDontSee('/2026/leclerc.webp', false);
    }

    /**
     * A driver nicknamed LeClutch (by his Jolpica id), with the given images
     * ("2026/leclerc--victory") drawn and measured.
     *
     * @param  list<string>  $images
     */
    private function drawn(string $jolpicaId, array $images): Driver
    {
        $driver = Driver::factory()->create(['jolpica_driver_id' => $jolpicaId]);
        DriverNickname::factory()->create(['driver_id' => $driver->id, 'nickname' => 'LeClutch']);

        foreach ($images as $image) {
            $this->image($image);
        }

        $this->artisan('oof:figure-boxes')->assertSuccessful();
        app()->forgetInstance(FigureBoxes::class);

        return $driver;
    }

    private function image(string $name): void
    {
        $image = imagecreatetruecolor(400, 400);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagefilledrectangle($image, 100, 100, 300, 300, imagecolorallocate($image, 230, 30, 30));

        $path = $this->artDirectory."/characters/drivers/{$name}.png";
        File::ensureDirectoryExists(dirname($path));
        imagepng($image, $path);
    }
}
