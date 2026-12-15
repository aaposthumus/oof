<?php

namespace Tests\Feature\Cast;

use App\Filament\Resources\CastDrivers\Pages\EditCastDriver;
use App\Filament\Resources\CastDrivers\Pages\ListCastDrivers;
use App\Filament\Resources\Characters\Pages\EditCharacter;
use App\Models\Character;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

class ArchiveDriversTest extends TestCase
{
    use BuildsCast;
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible();
        $this->travelTo('2027-01-10 12:00:00');
    }

    public function test_a_driver_who_only_raced_in_the_archive_has_a_page_but_is_not_on_the_cast(): void
    {
        $this->racer('SoftLanding', $this->team(2027, 'mclaren'), 1);
        $this->racer('OldTimer', $this->team(2025, 'haas'), 20);

        $this->get('/cast')->assertOk()->assertDontSee('OldTimer');
        $this->get('/cast/oldtimer')->assertOk()->assertSee('OldTimer')->assertSee('aria-current="page">2025<', false);
    }

    public function test_without_a_nickname_he_is_his_number_with_the_placeholder_and_never_his_real_name(): void
    {
        $driver = $this->racer(null, $this->team(2024, 'rb'), 3, driver: ['given_name' => 'Daniel', 'family_name' => 'Ricciardo', 'jolpica_driver_id' => 'ricciardo']);

        $this->get("/cast/driver-{$driver->id}")
            ->assertOk()
            ->assertSee('No. 3')
            ->assertSee('characters/drivers/no-nickname.png', false)
            ->assertDontSee('Ricciardo')
            ->assertDontSee('ricciardo')
            ->assertDontSee('Daniel');
    }

    public function test_the_cms_lists_the_archive_drivers_who_still_need_a_nickname(): void
    {
        $this->asAdmin();
        $named = $this->racer('SoftLanding', $this->team(2027, 'mclaren'), 1);
        $unnamed = $this->racer(null, $this->team(2024, 'haas'), 20);
        $before = $this->racer(null, $this->team(2019, 'haas'), 8);

        Livewire::test(ListCastDrivers::class)
            ->assertCanSeeTableRecords([$named, $unnamed])
            ->assertCanNotSeeTableRecords([$before])
            ->filterTable('needs_nickname')
            ->assertCanSeeTableRecords([$unnamed])
            ->assertCanNotSeeTableRecords([$named]);
    }

    public function test_the_reveal_time_is_set_in_the_cms(): void
    {
        $this->asAdmin();
        $driver = $this->racer('SoftLanding', $this->team(2027, 'mclaren'), 1);

        Livewire::test(EditCastDriver::class, ['record' => $driver->getRouteKey()])
            ->fillForm(['reveal_at' => '2027-01-20 18:00'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('2027-01-20 18:00:00', $driver->refresh()->reveal_at->format('Y-m-d H:i:s'));
        $this->get('/cast/softlanding')->assertNotFound();
    }

    public function test_a_bio_is_written_and_approved_in_the_cms(): void
    {
        $this->asAdmin();
        $rufus = Character::query()->where('key', 'rufus-oofley')->firstOrFail();

        Livewire::test(EditCharacter::class, ['record' => $rufus->getRouteKey()])
            ->fillForm(['bio' => 'Rufus reads the results.', 'bio_approved' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/cast')->assertSee('Rufus reads the results.');
    }

    private function asAdmin(): void
    {
        config(['admin.emails' => ['admin@example.com']]);
        $this->actingAs(User::factory()->create(['email' => 'admin@example.com']));
        Filament::setCurrentPanel('nimda');
    }
}
