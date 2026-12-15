<?php

namespace Tests\Feature\Races;

use App\Enums\AchievementTier;
use App\Enums\AwardStatus;
use App\Models\Achievement;
use App\Models\Driver;
use App\Models\DriverNickname;
use App\Models\Round;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\BuildsRaceWeekends;
use Tests\TestCase;

class ArchiveLockTest extends TestCase
{
    use BuildsRaceWeekends;
    use LazilyRefreshDatabase;

    private Round $archive;

    private Achievement $achievement;

    private ?string $artDirectory = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2027);
        $this->archive = $this->weekend(2025, 8, '2025-05-25');
        $this->achievement = Achievement::factory()->create(['key' => 'lock_test_stamp', 'name' => 'Secret Sauce', 'tier' => AchievementTier::Gold, 'description' => 'A description nobody should read yet.']);
        $driver = Driver::factory()->create();
        DriverNickname::factory()->for($driver)->create(['nickname' => 'GoldRush']);
        $this->stampFor($this->achievement, $this->archive, driver: $driver);
        $this->travelTo('2027-03-01');
    }

    protected function tearDown(): void
    {
        if ($this->artDirectory !== null) {
            File::deleteDirectory($this->artDirectory);
        }

        parent::tearDown();
    }

    public function test_archive_stamp_not_yet_unlocked_this_season_is_a_lock_with_its_count_and_earners(): void
    {
        $response = $this->get('/races/2025/monaco')->assertOk();

        $response->assertDontSee('Secret Sauce');
        $response->assertDontSee('A description nobody should read yet.');
        $response->assertDontSee('/stamps/lock_test_stamp/', false);
        $response->assertSee('stamp--gold stamp--locked', false);
        $response->assertSee('<span class="stamp-tile__name stamp-tile__name--locked">Locked</span>', false);
        $response->assertSee("Locked until it's earned this season", false);
        $response->assertSee('GoldRush');
    }

    public function test_locked_stamp_of_the_weekend_is_a_lock_but_the_facts_name_the_driver(): void
    {
        $response = $this->get('/races/2025/monaco')->assertOk();

        $response->assertSee('<p class="sotw-card__name sotw-card__name--locked">Locked until it\'s earned this season</p>', false);
        $response->assertSee('GoldRush earned the stamp of the weekend.');
    }

    public function test_locked_stamp_on_the_overview_polaroid(): void
    {
        $this->get('/races/2025')->assertOk()->assertSee('title="Stamp of the weekend: locked"', false)->assertDontSee('Secret Sauce');
    }

    public function test_once_unlocked_this_season_the_archive_tiles_open(): void
    {
        $current = $this->weekend(2027, 1, '2027-02-14', 'Australian Grand Prix', 'Australia');
        $this->stampFor($this->achievement, $current);

        $response = $this->get('/races/2025/monaco')->assertOk();

        $response->assertSee('Secret Sauce');
        $response->assertSee('A description nobody should read yet.');
        $response->assertDontSee('stamp--locked', false);
    }

    public function test_a_pending_award_this_season_does_not_unlock(): void
    {
        $current = $this->weekend(2027, 1, '2027-02-14', 'Australian Grand Prix', 'Australia');
        $this->stampFor($this->achievement, $current, attributes: ['status' => AwardStatus::Pending]);

        $this->get('/races/2025/monaco')->assertOk()->assertDontSee('Secret Sauce');
    }

    public function test_stamp_art_is_served_only_once_unlocked(): void
    {
        $this->artDirectory = storage_path('framework/testing/stamp-art-'.uniqid());
        File::ensureDirectoryExists($this->artDirectory.'/oof');
        $image = imagecreatetruecolor(200, 250);
        imagepng($image, $this->artDirectory.'/oof/lock-test-stamp.png');
        config(['stamps.art_path' => $this->artDirectory, 'races.art_cache_path' => $this->artDirectory.'/cache']);

        $this->get('/stamps/lock_test_stamp/480.webp')->assertNotFound();

        $this->stampFor($this->achievement, $this->weekend(2027, 1, '2027-02-14', 'Australian Grand Prix', 'Australia'));

        $this->get('/stamps/lock_test_stamp/480.webp')->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get('/stamps/lock_test_stamp/333.webp')->assertNotFound();
    }
}
