<?php

namespace Tests\Feature\Cast;

use App\Filament\Resources\DriverNicknames\Pages\CreateDriverNickname;
use App\Models\Driver;
use App\Models\DriverNickname;
use App\Models\User;
use App\Support\Races\ArtResizer;
use App\Support\Races\Artwork;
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
        config(['races.art_path' => $this->artDirectory, 'races.art_cache_path' => $this->artDirectory.'/cache']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->artDirectory);

        parent::tearDown();
    }

    public function test_the_identity_portrait_shows_on_the_cast_and_driver_pages_and_the_headshot_is_cut_from_it(): void
    {
        $this->portrait('leclerc');
        $this->racer('LeClutch', $this->team(2027, 'ferrari'), 16, driver: ['jolpica_driver_id' => 'leclerc']);
        $this->racer('HammerOn', $this->team(2027, 'ferrari'), 44, driver: ['jolpica_driver_id' => 'hamilton']);

        $this->get('/cast')
            ->assertOk()
            ->assertSee('/art/driver-headshots/240/leclerc.webp?v=', false)
            ->assertSee('/art/drivers/800/leclerc.webp?v=', false)
            ->assertSee('data-art-placeholder="characters/drivers/hamilton.png"', false);

        $this->get('/cast/leclutch')->assertOk()->assertSee('/art/drivers/800/leclerc.webp?v=', false);

        $this->get('/art/driver-headshots/240/leclerc.webp')->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get('/art/drivers/480/leclerc.webp')->assertOk();
    }

    public function test_the_headshot_is_a_square_around_the_helmet_at_the_top_of_the_figure(): void
    {
        $source = $this->portrait('leclerc');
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

    public function test_the_five_poses_have_their_own_names_next_to_the_portrait(): void
    {
        $driver = Driver::factory()->create(['jolpica_driver_id' => 'leclerc']);
        DriverNickname::factory()->create(['driver_id' => $driver->id, 'nickname' => 'LeClutch']);
        $this->portrait('leclerc--victory');

        $this->assertTrue(Artwork::driverPose($driver, 'victory')->exists());
        $this->assertSame('characters/drivers/leclerc--victory.png', Artwork::driverPose($driver, 'victory')->relativePath());
        $this->assertSame(
            ['leclerc--victory', 'leclerc--shocked', 'leclerc--shrug', 'leclerc--sheepish', 'leclerc--birthday'],
            array_map(fn (string $pose): string => Artwork::driverPose($driver, $pose)->name, Artwork::DRIVER_POSES),
        );

        $this->expectException(InvalidArgumentException::class);
        Artwork::driverPose($driver, 'dancing');
    }

    public function test_a_nickname_set_in_the_cms_switches_an_archive_drivers_address_and_art_at_once(): void
    {
        config(['admin.emails' => ['admin@example.com']]);
        $this->actingAs(User::factory()->create(['email' => 'admin@example.com']));
        Filament::setCurrentPanel('nimda');
        $this->portrait('kevin-magnussen');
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
            ->assertSee('/art/drivers/800/kevin-magnussen.webp?v=', false)
            ->assertDontSee('no-nickname');
    }

    /**
     * A portrait like the real ones: a white square with a helmet (circle)
     * at the top centre and a wide car below it, off to the left.
     */
    private function portrait(string $name): string
    {
        $image = imagecreatetruecolor(1000, 1000);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagefilledellipse($image, 500, 260, 300, 300, imagecolorallocate($image, 60, 140, 220));
        imagefilledrectangle($image, 100, 450, 800, 800, imagecolorallocate($image, 230, 120, 30));

        $path = $this->artDirectory."/characters/drivers/{$name}.png";
        imagepng($image, $path);

        return $path;
    }
}
