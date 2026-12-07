<?php

namespace Tests\Feature\Admin;

use App\Enums\TaskUrgency;
use App\Filament\Tasks\TaskList;
use App\Filament\Widgets\DashboardTasks;
use App\Models\DashboardTaskDismissal;
use App\Models\Round;
use App\Models\Season;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTasksTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['admin.emails' => ['admin@example.com']]);

        $this->actingAs(User::factory()->create(['email' => 'admin@example.com']));
        Filament::setCurrentPanel('nimda');
        $this->travelTo(CarbonImmutable::parse('2026-12-07 12:00:00'));
    }

    private function round(int $year, int $number, string $date, string $name = 'Abu Dhabi Grand Prix'): Round
    {
        return Round::factory()->for(Season::firstOrCreate(['year' => $year]))->create(['round_number' => $number, 'date' => $date, 'name' => $name]);
    }

    public function test_urgency_is_overdue_before_today_this_week_up_to_seven_days_then_later(): void
    {
        $today = CarbonImmutable::parse('2026-12-07');

        $this->assertSame(TaskUrgency::Overdue, TaskUrgency::of($today->subDay(), $today));
        $this->assertSame(TaskUrgency::ThisWeek, TaskUrgency::of($today, $today));
        $this->assertSame(TaskUrgency::ThisWeek, TaskUrgency::of($today->addDays(7), $today));
        $this->assertSame(TaskUrgency::Later, TaskUrgency::of($today->addDays(8), $today));
    }

    public function test_every_task_type_class_is_found_with_a_unique_key(): void
    {
        $types = app(TaskList::class)->types();

        $this->assertCount(count(glob(app_path('Filament/Tasks/Types/*.php'))), $types);
        $this->assertContains('built_different', array_keys($types));
    }

    public function test_tasks_come_overdue_first_then_by_due_date(): void
    {
        $this->round(2026, 24, '2026-12-13');
        $this->round(2025, 24, '2025-12-07', 'Qatar Grand Prix');

        $tasks = app(TaskList::class)->tasks(CarbonImmutable::now());

        $this->assertSame(['tyre_nominations', 'classics_pick', 'close_season'], $tasks->pluck('type')->unique()->values()->all());
        $this->assertTrue($tasks->pluck('dueOn')->sliding(2)->every(fn ($pair) => $pair->first()->lte($pair->last())));
    }

    public function test_widget_lists_tasks_grouped_by_urgency_with_their_reason(): void
    {
        $round = $this->round(2026, 24, '2026-12-13');

        Livewire::test(DashboardTasks::class)
            ->assertSee('Tasks')
            ->assertSee('Due this week')
            ->assertSee('Enter the tyre nominations')
            ->assertSee('2026 Abu Dhabi GP: tyre nominations missing, race on 13 Dec')
            ->assertTableActionVisible('open', "tyre_nominations|round:{$round->id}")
            ->assertTableActionVisible('dismiss', "tyre_nominations|round:{$round->id}");
    }

    public function test_widget_says_so_when_nothing_is_due(): void
    {
        Livewire::test(DashboardTasks::class)->assertSee('Nothing to do');
    }

    public function test_snoozing_hides_a_task_until_the_day_and_it_comes_back_after(): void
    {
        $round = $this->round(2026, 24, '2026-12-13');
        $key = "tyre_nominations|round:{$round->id}";

        Livewire::test(DashboardTasks::class)
            ->callTableAction('snooze', $key, ['until' => '2026-12-09', 'reason' => 'Pirelli publishes on Tuesday.'])
            ->assertHasNoTableActionErrors()
            ->assertDontSee('Enter the tyre nominations');

        $dismissal = DashboardTaskDismissal::query()->sole();
        $this->assertSame('2026-12-09', $dismissal->snoozed_until->toDateString());
        $this->assertSame(auth()->id(), $dismissal->user_id);

        $this->travelTo(CarbonImmutable::parse('2026-12-09 08:00:00'));

        Livewire::test(DashboardTasks::class)->assertSee('Enter the tyre nominations');
    }

    public function test_dismissing_needs_a_reason_and_can_be_undone_from_the_filter(): void
    {
        $round = $this->round(2026, 24, '2026-12-13');
        $key = "tyre_nominations|round:{$round->id}";

        Livewire::test(DashboardTasks::class)
            ->callTableAction('dismiss', $key, ['reason' => ''])
            ->assertHasTableActionErrors(['reason' => 'required']);

        Livewire::test(DashboardTasks::class)
            ->callTableAction('dismiss', $key, ['reason' => 'Race cancelled.'])
            ->assertDontSee('Enter the tyre nominations')
            ->filterTable('hidden', true)
            ->assertSee('Dismissed: Race cancelled.')
            ->callTableAction('restore', $key)
            ->filterTable('hidden', false)
            ->assertSee('Enter the tyre nominations');

        $this->assertDatabaseCount('dashboard_task_dismissals', 0);
    }

    public function test_a_task_that_cannot_be_dismissed_offers_only_a_snooze(): void
    {
        $this->round(2026, 23, '2026-12-06');

        Livewire::test(DashboardTasks::class)
            ->assertTableActionHidden('dismiss', 'close_season|season:2026')
            ->assertTableActionVisible('snooze', 'close_season|season:2026')
            ->assertSee('php artisan oof:oofscore:close 2026');

        $this->expectException(InvalidArgumentException::class);
        app(TaskList::class)->hide('close_season', 'season:2026', null, 'No.', null);
    }

    public function test_the_dashboard_shows_the_tasks_widget(): void
    {
        $this->get(Filament::getPanel('nimda')->getUrl())
            ->assertOk()
            ->assertSeeLivewire(DashboardTasks::class);

        $this->assertSame(DashboardTasks::class, array_values(Filament::getPanel('nimda')->getWidgets())[0]);
    }
}
