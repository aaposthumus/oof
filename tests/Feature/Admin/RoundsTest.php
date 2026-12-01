<?php

namespace Tests\Feature\Admin;

use App\Enums\AchievementShelf;
use App\Enums\AchievementTier;
use App\Enums\AwardStatus;
use App\Enums\RecipientType;
use App\Enums\SessionType;
use App\Filament\Resources\AchievementAwards\AchievementAwardResource;
use App\Filament\Resources\Rounds\Pages\ListRounds;
use App\Filament\Resources\Rounds\Pages\ViewRound;
use App\Filament\Resources\Rounds\RoundResource;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\DriverEntry;
use App\Models\Season;
use App\Models\SeasonTeam;
use App\Models\SessionLap;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Date;
use Livewire\Livewire;
use Tests\Concerns\BuildsSessions;
use Tests\TestCase;

class RoundsTest extends TestCase
{
    use BuildsSessions, LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['admin.emails' => ['admin@example.com']]);

        $this->actingAs(User::factory()->create(['email' => 'admin@example.com']));
        Filament::setCurrentPanel('nimda');
        Date::setTestNow('2024-11-03 12:00:00');
        $this->catalogue();
    }

    public function test_lists_the_current_season_newest_round_first_with_what_is_in(): void
    {
        $older = $this->round(2024, 3, ['name' => 'Older GP', 'date' => '2024-03-03']);
        $newer = $this->round(2024, 4, ['name' => 'Newer GP', 'date' => '2024-04-04']);
        $lastYear = $this->round(2023, 9, ['name' => 'Last Year GP']);
        $race = $this->raceSession(SessionType::Race, $newer);
        $this->resultFor($this->car($race, 1));
        $this->message($race, 'GREEN LIGHT');

        Livewire::test(ListRounds::class)
            ->assertCanSeeTableRecords([$newer, $older], inOrder: true)
            ->assertCanNotSeeTableRecords([$lastYear])
            ->assertTableColumnStateSet('has_race_results', true, $newer)
            ->assertTableColumnStateSet('has_qualifying', false, $newer)
            ->assertTableColumnStateSet('has_openf1_data', true, $newer)
            ->assertTableColumnStateSet('has_race_results', false, $older)
            ->assertTableColumnStateSet('has_openf1_data', false, $older)
            ->filterTable('season', Season::firstWhere('year', 2023)->id)
            ->assertCanSeeTableRecords([$lastYear])
            ->assertCanNotSeeTableRecords([$newer, $older]);
    }

    public function test_a_round_page_shows_each_session_and_links_its_awards(): void
    {
        $round = $this->round(2024, 5, ['name' => 'Mexico City Grand Prix']);
        $race = $this->raceSession(SessionType::Race, $round);
        $qualifying = $this->raceSession(SessionType::Qualifying, $round);
        $practice = $this->raceSession(SessionType::Practice1, $round);

        $winner = $this->car($race, 12);
        $retired = $this->car($race, 77);
        $this->resultFor($winner, ['position' => 1, 'position_text' => '1', 'grid' => 2, 'status' => 'Finished', 'time_text' => '1:35:01.234', 'points' => 25, 'fastest_lap_rank' => 1, 'fastest_lap_time_millis' => 78_901]);
        $this->resultFor($retired, ['position' => null, 'position_text' => 'R', 'grid' => 5, 'status' => 'Accident', 'is_classified' => false, 'classification_order' => 20]);
        $this->resultFor($this->car($race, 3), ['position' => null, 'position_text' => 'D', 'status' => 'Disqualified', 'is_classified' => false, 'classification_order' => 21]);
        $this->resultFor($this->car($race, 4), ['position' => null, 'position_text' => 'W', 'status' => 'Did not start', 'is_classified' => false, 'classification_order' => 22]);
        $this->message($race, 'CAR 77 (BOT) STOPPED AT TURN 7');

        $this->qualifying($this->car($qualifying, 12), 1, 80_100, 79_500, 78_321);
        $driver = $this->car($practice, 77);
        SessionLap::factory()->create(['race_session_id' => $practice->id, 'driver_number' => 77, 'driver_entry_id' => $driver->id, 'lap_number' => 1, 'duration_millis' => 81_000]);
        SessionLap::factory()->create(['race_session_id' => $practice->id, 'driver_number' => 77, 'driver_entry_id' => $driver->id, 'lap_number' => 2, 'duration_millis' => 80_250]);

        $award = AchievementAward::factory()->create([
            'race_session_id' => $race->id,
            'driver_entry_id' => $retired->id,
            'driver_id' => $retired->driver_id,
            'achievement_id' => Achievement::firstWhere('key', 'home_before_dinner')->id,
            'status' => AwardStatus::Pending,
        ]);

        $award->achievement->update(['description' => 'Retired from the race.']);

        Livewire::test(ViewRound::class, ['record' => $round->getRouteKey()])
            ->assertSee('Mexico City Grand Prix')
            ->assertSeeText('Retired from the race.')
            ->assertSeeInOrder(['FP1', 'Qualifying', 'Race', 'Awards'])
            ->assertSeeText('1:35:01.234')
            ->assertSeeText('1:18.901 (fastest)')
            ->assertSeeText('Accident')
            ->assertSeeText('DSQ · Disqualified')
            ->assertSeeText('DNS · Did not start')
            ->assertSeeText('1:18.321')
            ->assertSeeText('1:20.250')
            ->assertSeeText('CAR 77 (BOT) STOPPED AT TURN 7')
            ->assertSeeHtml(AchievementAwardResource::getUrl('view', ['record' => $award]));
    }

    public function test_the_round_page_renders_the_details_beside_the_awards(): void
    {
        $round = $this->round(2024, 22, ['name' => 'Qatar Grand Prix', 'short_name' => 'Qatar']);
        $this->raceSession(SessionType::Race, $round);

        Livewire::test(ViewRound::class, ['record' => $round->getRouteKey()])
            ->assertOk()
            ->assertSeeInOrder(['Season', '2024', 'Round', '22', 'Qatar Grand Prix', 'Circuit', 'Date'])
            ->assertSeeText('By driver');
    }

    public function test_the_dropdown_lists_rounds_newest_first_grouped_by_season(): void
    {
        $first = $this->round(2023, 1, ['short_name' => 'Bahrain']);
        $this->round(2023, 22, ['short_name' => 'Abu Dhabi']);
        $this->round(2024, 3, ['short_name' => 'Australia']);
        $latest = $this->round(2024, 22, ['short_name' => 'Qatar']);

        $component = Livewire::test(ViewRound::class, ['record' => $latest->getRouteKey()]);

        $this->assertSame([2024, 2023], array_keys($component->instance()->roundJumpOptions()));
        $component->assertSeeHtmlInOrder(['R22 Qatar', 'R3 Australia', 'R22 Abu Dhabi', 'R1 Bahrain'])
            ->set('jumpToRound', $first->id)
            ->assertRedirect(RoundResource::getUrl('view', ['record' => $first]));
    }

    public function test_by_driver_puts_a_platinum_driver_above_one_with_only_bronze_icons(): void
    {
        $round = $this->round(2024, 5);
        $race = $this->raceSession(SessionType::Race, $round);
        $quiet = $this->car($race, 1);
        $loud = $this->car($race, 2);

        $this->awardTo($quiet, AchievementTier::Bronze, 'Quiet Bronze');
        $this->awardTo($loud, AchievementTier::Bronze, 'Loud Bronze');
        $this->awardTo($loud, AchievementTier::Platinum, 'Loud Platinum');
        $this->awardTo($loud, AchievementTier::Gold, 'Loud Gold');

        $name = fn ($entry) => "{$entry->driver->given_name} {$entry->driver->family_name}";

        Livewire::test(ViewRound::class, ['record' => $round->getRouteKey()])
            ->assertSeeHtmlInOrder([$name($loud), 'Loud Platinum', 'Loud Gold', 'Loud Bronze', $name($quiet), 'Quiet Bronze']);
    }

    public function test_by_driver_keeps_team_and_safety_car_awards_in_their_own_groups_at_the_end(): void
    {
        $round = $this->round(2024, 6);
        $race = $this->raceSession(SessionType::Race, $round);
        $driver = $this->car($race, 1);
        $team = SeasonTeam::factory()->create(['season_id' => $round->season_id, 'name' => 'Red Bull']);

        $this->awardTo($driver, AchievementTier::Bronze, 'Driver Bronze');
        AchievementAward::factory()->create([
            'race_session_id' => $race->id,
            'recipient_type' => RecipientType::Team,
            'season_team_id' => $team->id,
            'achievement_id' => Achievement::factory()->create(['name' => 'In Tandem', 'recipient_type' => RecipientType::Team, 'tier' => AchievementTier::Silver, 'shelf' => AchievementShelf::Oof])->id,
        ]);
        AchievementAward::factory()->create([
            'race_session_id' => $race->id,
            'recipient_type' => RecipientType::SafetyCar,
            'achievement_id' => Achievement::factory()->create(['name' => 'Out Again', 'recipient_type' => RecipientType::SafetyCar, 'tier' => null, 'shelf' => AchievementShelf::SafetyCar])->id,
        ]);

        Livewire::test(ViewRound::class, ['record' => $round->getRouteKey()])
            ->assertOk()
            ->assertSeeHtmlInOrder(["{$driver->driver->given_name} {$driver->driver->family_name}", 'Driver Bronze', 'Team', 'In Tandem', 'Red Bull', 'Safety Car', 'Out Again']);
    }

    private function awardTo(DriverEntry $entry, AchievementTier $tier, string $name): AchievementAward
    {
        $achievement = Achievement::factory()->create(['name' => $name, 'tier' => $tier, 'shelf' => AchievementShelf::Oof]);

        return AchievementAward::factory()->create([
            'race_session_id' => $entry->race_session_id,
            'driver_entry_id' => $entry->id,
            'driver_id' => $entry->driver_id,
            'achievement_id' => $achievement->id,
        ]);
    }
}
