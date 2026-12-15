<?php

namespace Tests\Feature\Cast;

use App\Models\Achievement;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

class RevealTest extends TestCase
{
    use BuildsCast;
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible();
        $this->travelTo('2027-01-10 12:00:00');
    }

    public function test_before_his_reveal_a_driver_is_a_silhouette_on_the_cast_page_and_has_no_page(): void
    {
        $this->racer('Plasteri', $this->team(2027, 'mclaren'), 81, driver: ['reveal_at' => '2027-01-20 18:00:00']);

        $this->get('/cast')
            ->assertOk()
            ->assertSee('headshot--hidden', false)
            ->assertSee('A driver still to be revealed')
            ->assertSee('???')
            ->assertDontSee('Plasteri')
            ->assertDontSee('>81<', false)
            ->assertDontSee('/cast/plasteri');

        $this->get('/cast/plasteri')->assertNotFound();
    }

    public function test_he_appears_the_moment_his_reveal_time_passes(): void
    {
        $this->racer('Plasteri', $this->team(2027, 'mclaren'), 81, driver: ['reveal_at' => '2027-01-20 18:00:00']);

        $this->travelTo('2027-01-20 18:00:01');

        $this->get('/cast')->assertOk()->assertSee('Plasteri')->assertDontSee('headshot--hidden', false);
        $this->get('/cast/plasteri')->assertOk();
    }

    public function test_the_published_reveal_reel_wins_over_the_reveal_time(): void
    {
        $this->racer('Plasteri', $this->team(2027, 'mclaren'), 81, driver: [
            'reveal_at' => '2027-01-20 18:00:00',
            'reveal_reel_posted_at' => '2027-01-09 09:00:00',
        ]);

        $this->get('/cast/plasteri')->assertOk();
    }

    public function test_a_driver_without_a_reveal_time_counts_as_revealed(): void
    {
        $this->racer('Plasteri', $this->team(2027, 'mclaren'), 81);

        $this->get('/cast/plasteri')->assertOk();
        $this->get('/cast')->assertSee('Plasteri')->assertDontSee('???');
    }

    public function test_he_is_hidden_on_the_race_pages_too(): void
    {
        $this->racesPagesVisible(2025);
        $driver = $this->racer('Plasteri', $this->team(2025, 'mclaren'), 81, driver: ['reveal_at' => '2027-01-20 18:00:00']);
        $round = $this->weekend(2025, 8, '2025-05-25');
        $this->stampFor(Achievement::factory()->create(), $round, driver: $driver);

        $this->get('/races/2025/monaco')
            ->assertOk()
            ->assertSee('???')
            ->assertSee('A driver still to be revealed')
            ->assertDontSee('Plasteri');
    }

    public function test_once_revealed_race_pages_link_to_his_driver_page(): void
    {
        $this->racesPagesVisible(2025);
        $driver = $this->racer('Plasteri', $this->team(2025, 'mclaren'), 81);
        $round = $this->weekend(2025, 8, '2025-05-25');
        $this->stampFor(Achievement::factory()->create(), $round, driver: $driver);

        $this->get('/races/2025/monaco')
            ->assertOk()
            ->assertSee('href="'.route('cast.driver', ['slug' => 'plasteri', 'year' => 2025]).'"', false);
    }
}
