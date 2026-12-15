<?php

namespace Tests\Feature\Races;

use App\Support\Races\RaceCalendar;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsRaceWeekends;
use Tests\TestCase;

class RacesUrlsTest extends TestCase
{
    use BuildsRaceWeekends;
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible();
    }

    public function test_slug_is_the_race_name_without_grand_prix(): void
    {
        $this->assertSame('monaco', RaceCalendar::slug($this->weekend(2025, 8, '2025-05-25')));
        $this->assertSame('mexico-city', RaceCalendar::slug($this->weekend(2025, 20, '2025-10-26', 'Mexico City Grand Prix', 'Mexico City')));
        $this->assertSame('70th-anniversary', RaceCalendar::slug($this->weekend(2023, 5, '2023-08-09', '70th Anniversary Grand Prix', 'Great Britain')));
    }

    public function test_race_page_is_found_by_year_and_slug(): void
    {
        $this->weekend(2025, 8, '2025-05-25');
        $this->weekend(2025, 20, '2025-10-26', 'Mexico City Grand Prix', 'Mexico City');

        $this->get('/races/2025/monaco')->assertOk()->assertSee('<h1 class="race-hero__title">Monaco</h1>', false);
        $this->get('/races/2025/mexico-city')->assertOk()->assertSee('Mexico City');
        $this->assertSame(url('/races/2025/monaco'), route('races.show', [2025, 'monaco']));
    }

    public function test_archive_season_and_current_season_overviews(): void
    {
        $this->weekend(2025, 8, '2025-05-25');

        $this->get('/races')->assertOk()->assertSee('Races · 2027');
        $this->get('/races/2025')->assertOk()->assertSee('Monaco');
        $this->get('/races/2023')->assertOk();
        $this->get('/races/2027')->assertRedirect(route('races'));
    }

    public function test_seasons_before_2023_and_unknown_races_are_not_found(): void
    {
        $this->weekend(2019, 6, '2019-05-26');
        $this->weekend(2025, 8, '2025-05-25');

        $this->get('/races/2019')->assertNotFound();
        $this->get('/races/2019/monaco')->assertNotFound();
        $this->get('/races/2022')->assertNotFound();
        $this->get('/races/2028')->assertNotFound();
        $this->get('/races/2025/nowhere')->assertNotFound();
        $this->get('/races/2026/monaco')->assertNotFound();
    }

    public function test_races_pages_stay_hidden_until_the_site_is_live(): void
    {
        config(['oof.pages_visible' => false, 'oof.site_live' => false]);
        $this->weekend(2025, 8, '2025-05-25');

        $this->get('/races')->assertRedirect('/');
        $this->get('/races/2025')->assertRedirect('/');
        $this->get('/races/2025/monaco')->assertRedirect('/');
    }

    public function test_header_races_link_points_to_the_races_page(): void
    {
        $this->get('/races')->assertSee('href="'.route('races').'"', false);
    }
}
