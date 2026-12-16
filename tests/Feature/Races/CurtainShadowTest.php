<?php

namespace Tests\Feature\Races;

use App\Models\Round;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\BuildsRaceWeekends;
use Tests\TestCase;

class CurtainShadowTest extends TestCase
{
    use BuildsRaceWeekends;
    use LazilyRefreshDatabase;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2027);
        $this->directory = storage_path('framework/testing/curtain-shadow-'.uniqid());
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

    public function test_the_closed_curtain_shows_the_flag_wavers_shadow_from_its_mask(): void
    {
        $round = $this->weekend(2027, 8, '2027-05-30');
        $circuit = $this->givenFlagWaver($round, withMask: true);
        $this->travelTo('2027-05-30 17:00:00');

        $response = $this->get('/races/2027/monaco')->assertOk();

        $response->assertSee('<div class="curtain-stage" data-curtain>', false);
        $response->assertSee("url('".url("/art/flag-waver-shadows/480/{$circuit}.webp").'?v=', false);
        $this->assertSame(2, substr_count($response->getContent(), 'data-curtain-shadow'));
        $response->assertSee('curtain-stage__backlight', false);
        $response->assertDontSee('curtain-stage__reveal', false);
        $response->assertDontSee("/art/flag-wavers/800/{$circuit}.webp", false);
    }

    public function test_without_a_mask_the_curtain_stays_closed_without_a_shadow(): void
    {
        $round = $this->weekend(2027, 8, '2027-05-30');
        $this->givenFlagWaver($round, withMask: false);
        $this->travelTo('2027-05-30 17:00:00');

        $this->get('/races/2027/monaco')
            ->assertOk()
            ->assertSee('<div class="curtain-stage" data-curtain>', false)
            ->assertSee('curtain-stage__rod', false)
            ->assertDontSee('data-curtain-shadow', false)
            ->assertDontSee('curtain-stage__backlight', false);
    }

    public function test_without_the_flag_waver_image_there_is_no_shadow(): void
    {
        $this->weekend(2027, 8, '2027-05-30');
        $this->travelTo('2027-05-30 17:00:00');

        $this->get('/races/2027/monaco')
            ->assertOk()
            ->assertSee('<div class="curtain-stage" data-curtain>', false)
            ->assertDontSee('data-curtain-shadow', false);
    }

    public function test_the_open_curtain_shows_the_flag_waver_and_no_shadow(): void
    {
        $round = $this->weekend(2027, 8, '2027-05-30', attributes: ['flag_waver_posted_at' => '2027-05-30 16:20:00']);
        $circuit = $this->givenFlagWaver($round, withMask: true);
        $this->travelTo('2027-05-30 16:30:00');

        $this->get('/races/2027/monaco')
            ->assertOk()
            ->assertSee('<div class="curtain-stage is-open" data-curtain>', false)
            ->assertSee("/art/flag-wavers/800/{$circuit}.webp", false)
            ->assertDontSee('data-curtain-shadow', false)
            ->assertDontSee('curtain-stage__note', false);
    }

    public function test_the_shadow_is_served_as_webp_and_not_found_without_a_mask(): void
    {
        $round = $this->weekend(2027, 8, '2027-05-30');
        $circuit = $this->givenFlagWaver($round, withMask: true);

        $this->get("/art/flag-waver-shadows/480/{$circuit}.webp")->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get('/art/flag-waver-shadows/480/nowhere.webp')->assertNotFound();
    }

    /**
     * The round's flag-waver image, and optionally its mask; returns the
     * circuit's art name.
     */
    private function givenFlagWaver(Round $round, bool $withMask): string
    {
        $circuit = str_replace('_', '-', $round->circuit->jolpica_circuit_id);
        $source = $this->directory."/art/characters/flag-wavers/{$circuit}.png";
        $image = imagecreatetruecolor(160, 200);
        imagefilledrectangle($image, 0, 0, 159, 199, imagecolorallocate($image, 255, 255, 255));
        imagepng($image, $source);

        if ($withMask) {
            $mask = imagecreatetruecolor(160, 200);
            imagefilledrectangle($mask, 40, 40, 120, 199, imagecolorallocate($mask, 255, 255, 255));
            imagepng($mask, $this->directory.'/masks/test-model/'.sha1_file($source).'.png');
        }

        return $circuit;
    }
}
