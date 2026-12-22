<?php

namespace Tests\Feature\Races;

use App\Models\Achievement;
use App\Models\Driver;
use App\Models\DriverNickname;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\BuildsRaceWeekends;
use Tests\TestCase;

class ArtPlaceholderTest extends TestCase
{
    use BuildsRaceWeekends;
    use LazilyRefreshDatabase;

    private string $artDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2027);
        $this->artDirectory = storage_path('framework/testing/race-art-'.uniqid());
        File::ensureDirectoryExists($this->artDirectory);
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

    public function test_missing_art_shows_a_labelled_placeholder_in_the_same_frame(): void
    {
        $round = $this->weekend(2025, 8, '2025-05-25');
        $circuit = str_replace('_', '-', $round->circuit->jolpica_circuit_id);

        $response = $this->get('/races/2025/monaco')->assertOk();

        $response->assertSee('data-art-placeholder="backdrops/'.$circuit.'.png"', false);
        $response->assertSee('data-art-placeholder="dioramas/'.$circuit.'.png"', false);
        $response->assertSee('data-art-placeholder="characters/flag-wavers/'.$circuit.'.png"', false);
        $response->assertSee('<span class="art-placeholder__label">circuit backdrop · Monaco</span>', false);
        $response->assertSee('<span class="art-placeholder__label">flag-waver · Monaco</span>', false);
        $response->assertSee('class="art art-placeholder race-photo__image"', false);
    }

    public function test_existing_art_is_shown_resized(): void
    {
        $round = $this->weekend(2025, 8, '2025-05-25');
        $circuit = str_replace('_', '-', $round->circuit->jolpica_circuit_id);
        File::ensureDirectoryExists($this->artDirectory.'/backdrops');
        imagepng(imagecreatetruecolor(1600, 900), $this->artDirectory."/backdrops/{$circuit}.png");

        $response = $this->get('/races/2025/monaco')->assertOk();

        $response->assertDontSee('data-art-placeholder="backdrops/', false);
        $response->assertSee('/art/backdrops/800/'.$circuit.'.webp?v=', false);

        $this->get("/art/backdrops/480/{$circuit}.webp")->assertOk()->assertHeader('Content-Type', 'image/webp');
    }

    public function test_headshot_placeholder_keeps_the_number_roundel(): void
    {
        $round = $this->weekend(2025, 8, '2025-05-25');
        $driver = Driver::factory()->create();
        DriverNickname::factory()->create(['driver_id' => $driver->id]);
        $award = $this->stampFor(Achievement::factory()->create(), $round, driver: $driver);

        $response = $this->get('/races/2025/monaco')->assertOk();

        $response->assertSee('data-art-placeholder="characters/drivers/2025/'.str_replace('_', '-', $award->driver->jolpica_driver_id).'.png"', false);
        $response->assertSee('roundel--xs headshot__number">'.$award->driverEntry->car_number.'<', false);
    }

    public function test_a_driver_without_a_nickname_never_gets_his_own_art_path(): void
    {
        $round = $this->weekend(2025, 8, '2025-05-25');
        $driver = Driver::factory()->create(['jolpica_driver_id' => 'kevin_magnussen']);
        File::ensureDirectoryExists($this->artDirectory.'/characters/drivers/2024');
        imagepng(imagecreatetruecolor(100, 100), $this->artDirectory.'/characters/drivers/2024/kevin-magnussen.png');
        $this->artisan('oof:figure-boxes')->assertSuccessful();
        $this->stampFor(Achievement::factory()->create(), $round, driver: $driver);

        $response = $this->get('/races/2025/monaco')->assertOk();

        $response->assertSee('data-art-placeholder="characters/drivers/no-nickname.png"', false);
        $response->assertDontSee('kevin-magnussen');
    }

    public function test_art_route_rejects_unknown_kinds_widths_and_files(): void
    {
        File::ensureDirectoryExists($this->artDirectory.'/backdrops');
        imagepng(imagecreatetruecolor(100, 100), $this->artDirectory.'/backdrops/monaco.png');

        $this->get('/art/backdrops/480/monaco.webp')->assertOk();
        $this->get('/art/secrets/480/monaco.webp')->assertNotFound();
        $this->get('/art/backdrops/481/monaco.webp')->assertNotFound();
        $this->get('/art/backdrops/480/nowhere.webp')->assertNotFound();
    }
}
