<?php

namespace Tests\Feature\Cast;

use App\Enums\NicknameStatus;
use App\Models\DriverNickname;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

class DriverPageUrlsTest extends TestCase
{
    use BuildsCast;
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible();
        $this->travelTo('2027-01-10 12:00:00');
    }

    public function test_the_driver_page_lives_at_his_current_nickname(): void
    {
        $this->racer('Outlawson', $this->team(2027, 'rb'), 30);

        $this->get('/cast/outlawson')
            ->assertOk()
            ->assertSee('Outlawson')
            ->assertSee('Motto of Outlawson');
    }

    public function test_an_earlier_nickname_redirects_to_the_current_one(): void
    {
        $driver = $this->racer('Outlawson', $this->team(2027, 'rb'), 30);
        $first = $driver->nicknames()->first();
        $first->update(['status' => NicknameStatus::Retired]);
        DriverNickname::factory()->evolvingFrom($first)->create(['nickname' => 'LawFirm', 'status' => NicknameStatus::Active]);

        $this->get('/cast/outlawson')->assertRedirect('/cast/lawfirm')->assertStatus(301);
        $this->get('/cast/outlawson/2027')->assertRedirect('/cast/lawfirm/2027')->assertStatus(301);
        $this->get('/cast/lawfirm')->assertOk()->assertSee('LawFirm');
    }

    public function test_a_planned_nickname_is_not_an_address_yet(): void
    {
        $driver = $this->racer('Outlawson', $this->team(2027, 'rb'), 30);
        DriverNickname::factory()->evolvingFrom($driver->nicknames()->first())->create(['nickname' => 'LawFirm']);

        $this->get('/cast/lawfirm')->assertNotFound();
        $this->get('/cast/outlawson')->assertOk();
    }

    public function test_a_driver_without_a_nickname_has_a_stable_placeholder_address_that_later_redirects(): void
    {
        $driver = $this->racer(null, $this->team(2027, 'haas'), 31, driver: ['given_name' => 'Esteban', 'family_name' => 'Ocon']);

        $this->get("/cast/driver-{$driver->id}")
            ->assertOk()
            ->assertSee('No. 31')
            ->assertDontSee('Ocon');

        DriverNickname::factory()->create(['driver_id' => $driver->id, 'nickname' => 'OconAir']);

        $this->get("/cast/driver-{$driver->id}")->assertRedirect('/cast/oconair')->assertStatus(301);
    }

    public function test_unknown_drivers_and_seasons_he_did_not_race_are_not_found(): void
    {
        $this->racer('Outlawson', $this->team(2027, 'rb'), 30);

        $this->get('/cast/nobody')->assertNotFound();
        $this->get('/cast/outlawson/2024')->assertNotFound();
    }

    public function test_the_season_switcher_lists_only_the_seasons_he_raced(): void
    {
        $driver = $this->racer('Outlawson', $this->team(2027, 'rb'), 30);
        $this->seat($driver, $this->team(2025, 'rb'), 30);

        $this->get('/cast/outlawson')
            ->assertOk()
            ->assertSee('href="'.route('cast.driver', ['slug' => 'outlawson', 'year' => 2025]).'"', false)
            ->assertDontSee(route('cast.driver', ['slug' => 'outlawson', 'year' => 2026]));

        $this->get('/cast/outlawson/2025')->assertOk()->assertSee('Next season: 2027');
    }
}
