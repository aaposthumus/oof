<?php

namespace Tests\Feature\Cast;

use App\Filament\Resources\DriverNicknames\Pages\CreateDriverNickname;
use App\Models\Driver;
use App\Models\DriverNickname;
use App\Models\User;
use App\Support\Races\ArtResizer;
use App\Support\Races\Artwork;
use App\Support\Races\FigureBounds;
use App\Support\Races\FigureBoxes;
use App\Support\Races\HeadshotCrop;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

class DriverArtTest extends TestCase
{
    use BuildsCast;
    use LazilyRefreshDatabase;

    private string $artDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible();
        $this->travelTo('2027-01-10 12:00:00');
        $this->artDirectory = storage_path('framework/testing/driver-art-'.uniqid());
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

    public function test_the_identity_portrait_shows_on_the_cast_and_driver_pages_and_the_headshot_is_cut_from_it(): void
    {
        $this->portrait('2027/leclerc');
        $this->artisan('oof:figure-boxes')->assertSuccessful();
        $this->racer('LeClutch', $this->team(2027, 'ferrari'), 16, driver: ['jolpica_driver_id' => 'leclerc']);
        $this->racer('HammerOn', $this->team(2027, 'ferrari'), 44, driver: ['jolpica_driver_id' => 'hamilton']);

        $this->get('/cast')
            ->assertOk()
            ->assertSee('/art/driver-headshots/240/2027/leclerc.webp?v=', false)
            ->assertSee('/art/drivers/800/2027/leclerc.webp?v=', false)
            ->assertSee('data-art-placeholder="characters/drivers/2027/hamilton.png"', false);

        $this->get('/cast/leclutch')->assertOk()->assertSee('/art/drivers/800/2027/leclerc.webp?v=', false);

        $this->get('/art/driver-headshots/240/2027/leclerc.webp')->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get('/art/drivers/480/2027/leclerc.webp')->assertOk();
        $this->assertFileExists($this->artDirectory.'/cache/'.sha1_file($this->artDirectory.'/characters/drivers/2027/leclerc.png').'-headshot'.HeadshotCrop::VERSION.'-2027-240.webp', 'the headshot is cached by its season');
    }

    public function test_the_headshot_is_a_square_around_the_helmet_at_the_top_of_the_figure(): void
    {
        $source = $this->portrait('2027/leclerc');
        $crop = HeadshotCrop::of(imagecreatefrompng($source));

        $this->assertEqualsWithDelta(500, $crop['x'] + $crop['size'] / 2, 25, 'centred on the helmet, not on the car');
        $this->assertLessThan(200, $crop['y']);
        $this->assertGreaterThan(300, $crop['size']);
        $this->assertLessThan(700, $crop['size']);

        $headshot = imagecreatefromwebp(app(ArtResizer::class)->resized($source, 240, true));
        $this->assertSame([240, 240], [imagesx($headshot), imagesy($headshot)]);
    }

    public function test_a_helmet_at_the_very_top_stays_centred_with_background_above_it(): void
    {
        $image = imagecreatetruecolor(1000, 1000);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagefilledellipse($image, 500, 150, 300, 300, imagecolorallocate($image, 200, 160, 220));
        imagefilledrectangle($image, 100, 400, 800, 800, imagecolorallocate($image, 230, 30, 30));

        $crop = HeadshotCrop::of($image);
        $headshot = HeadshotCrop::cut($image);

        $this->assertLessThan(0, $crop['y']);
        $this->assertSame([$crop['size'], $crop['size']], [imagesx($headshot), imagesy($headshot)]);
        $this->assertSame(0xFFFFFF, imagecolorat($headshot, intdiv($crop['size'], 2), 2), 'padded with the background');
        $this->assertSame(0xC8A0DC, imagecolorat($headshot, intdiv($crop['size'], 2), 150 - $crop['y']), 'the helmet centre is inside');
    }

    public function test_a_measured_figure_is_placed_on_the_plate_by_its_box_and_a_changed_image_is_shown_whole(): void
    {
        $this->portrait('2027/leclerc');
        $this->racer('LeClutch', $this->team(2027, 'ferrari'), 16, driver: ['jolpica_driver_id' => 'leclerc']);

        $this->get('/cast')->assertOk()->assertDontSee('cast-plate__stage--figure', false);

        $this->artisan('oof:figure-boxes')->assertSuccessful();

        $this->get('/cast')
            ->assertOk()
            ->assertSee('cast-plate__stage cast-plate__stage--figure', false)
            ->assertSee('style="--figure-width: 0.70', false)
            ->assertSee('--figure-centre: 0.45', false)
            ->assertSee('--figure-feet: 0.8;"', false);
        $this->get('/cast/leclutch')->assertOk()->assertSee('--figure-width: 0.70', false);

        $this->portrait('2027/leclerc', helmet: false);
        app()->forgetInstance(FigureBoxes::class);

        $this->get('/cast')->assertOk()->assertDontSee('cast-plate__stage--figure', false)->assertDontSee('--figure-width', false);
    }

    public function test_the_figure_box_leaves_out_the_floor_shadow_but_keeps_grey_parts_of_the_figure(): void
    {
        $image = imagecreatetruecolor(1000, 1000);
        imagefill($image, 0, 0, imagecolorallocate($image, 254, 254, 254));
        imagefilledellipse($image, 500, 805, 900, 70, imagecolorallocate($image, 215, 212, 210));
        imagefilledellipse($image, 500, 800, 260, 24, imagecolorallocate($image, 160, 156, 152));
        imagefilledrectangle($image, 200, 400, 800, 650, imagecolorallocate($image, 230, 30, 30));
        imagefilledrectangle($image, 420, 650, 580, 799, imagecolorallocate($image, 30, 30, 120));
        imagefilledrectangle($image, 380, 200, 620, 230, imagecolorallocate($image, 190, 190, 190));

        $this->assertEqualsWithDelta(['left' => 200, 'top' => 200, 'right' => 800, 'bottom' => 799], FigureBounds::of($image), 3);
    }

    public function test_every_helmet_is_cut_to_the_same_size_centred_on_its_visor_whatever_sits_on_it(): void
    {
        $plain = $this->helmetPortrait();
        $hatted = $this->helmetPortrait(function (\GdImage $image): void {
            imagefilledrectangle($image, 150, 60, 850, 140, imagecolorallocate($image, 140, 80, 30));
            imagefilledellipse($image, 760, 300, 140, 160, imagecolorallocate($image, 250, 200, 40));
        });

        $plainCrop = HeadshotCrop::of($plain);
        $hattedCrop = HeadshotCrop::of($hatted);

        $this->assertSame($plainCrop['size'], $hattedCrop['size'], 'a hat and a raised hand do not shrink the helmet');
        $this->assertEqualsWithDelta(500, $hattedCrop['x'] + $hattedCrop['size'] / 2, 6, 'centred on the visor, not on the hat and hand');
        $this->assertEqualsWithDelta(2.1 * 300, $plainCrop['size'], 15);
    }

    public function test_the_five_poses_have_their_own_names_next_to_the_portrait(): void
    {
        $driver = Driver::factory()->create(['jolpica_driver_id' => 'leclerc']);
        DriverNickname::factory()->create(['driver_id' => $driver->id, 'nickname' => 'LeClutch']);
        $this->portrait('2026/leclerc--victory');
        $this->artisan('oof:figure-boxes')->assertSuccessful();

        $this->assertTrue(Artwork::driverPose($driver, 'victory', 2026)->exists());
        $this->assertSame('characters/drivers/2026/leclerc--victory.png', Artwork::driverPose($driver, 'victory', 2026)->relativePath());
        $this->assertSame(
            ['2026/leclerc--victory', '2026/leclerc--shocked', '2026/leclerc--shrug', '2026/leclerc--sheepish', '2026/leclerc--birthday'],
            array_map(fn (string $pose): string => Artwork::driverPose($driver, $pose, 2026)->name, Artwork::DRIVER_POSES),
        );

        $this->expectException(InvalidArgumentException::class);
        Artwork::driverPose($driver, 'dancing');
    }

    public function test_a_nickname_set_in_the_cms_switches_an_archive_drivers_address_and_art_at_once(): void
    {
        config(['admin.emails' => ['admin@example.com']]);
        $this->actingAs(User::factory()->create(['email' => 'admin@example.com']));
        Filament::setCurrentPanel('nimda');
        $this->portrait('2024/kevin-magnussen');
        $this->artisan('oof:figure-boxes')->assertSuccessful();
        $driver = $this->racer(null, $this->team(2024, 'haas'), 20, driver: ['jolpica_driver_id' => 'kevin_magnussen']);

        $this->get("/cast/driver-{$driver->id}")
            ->assertOk()
            ->assertSee('characters/drivers/no-nickname.png', false)
            ->assertDontSee('magnussen');

        Livewire::test(CreateDriverNickname::class)
            ->fillForm(['driver_id' => $driver->id, 'nickname' => 'MagnumForce'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->get("/cast/driver-{$driver->id}")->assertRedirect('/cast/magnumforce');
        $this->get('/cast/magnumforce')
            ->assertOk()
            ->assertSee('MagnumForce')
            ->assertSee('/art/drivers/800/2024/kevin-magnussen.webp?v=', false)
            ->assertDontSee('no-nickname');
    }

    /**
     * A portrait like the real ones: a white square with a helmet (circle)
     * at the top centre and a wide car below it, off to the left. Without
     * helmet: only the car, so the file changes. The name includes the
     * season folder ("2027/leclerc").
     */
    private function portrait(string $name, bool $helmet = true): string
    {
        $image = imagecreatetruecolor(1000, 1000);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));

        if ($helmet) {
            imagefilledellipse($image, 500, 260, 300, 300, imagecolorallocate($image, 60, 140, 220));
        }

        imagefilledrectangle($image, 100, 450, 800, 799, imagecolorallocate($image, 230, 120, 30));

        $path = $this->artDirectory."/characters/drivers/{$name}.png";
        File::ensureDirectoryExists(dirname($path));
        imagepng($image, $path);

        return $path;
    }

    /**
     * A helmet (circle) with a black visor 300 wide, centred at x 500, on a
     * car; the extra drawing goes on top.
     *
     * @param  (callable(\GdImage): void)|null  $extra
     */
    private function helmetPortrait(?callable $extra = null): \GdImage
    {
        $image = imagecreatetruecolor(1000, 1000);
        imagefill($image, 0, 0, imagecolorallocate($image, 254, 254, 254));
        imagefilledellipse($image, 500, 330, 440, 440, imagecolorallocate($image, 230, 120, 40));
        imagefilledrectangle($image, 350, 320, 649, 430, imagecolorallocate($image, 10, 10, 10));
        imagefilledrectangle($image, 100, 600, 900, 850, imagecolorallocate($image, 40, 90, 200));

        if ($extra !== null) {
            $extra($image);
        }

        return $image;
    }
}
