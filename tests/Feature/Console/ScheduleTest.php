<?php

namespace Tests\Feature\Console;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    public function test_digs_once_a_day_after_the_import_and_normalize_without_overlapping(): void
    {
        $events = collect(app(Schedule::class)->events());
        $dig = $events->sole(fn (Event $event) => str_contains($event->command, 'oof:dig'));
        $normalize = $events->sole(fn (Event $event) => str_contains($event->command, 'oof:normalize'));

        $this->assertSame('50 4 * * *', $dig->expression);
        $this->assertTrue($dig->withoutOverlapping);
        $this->assertSame('30 * * * *', $normalize->expression);
    }

    public function test_scores_classics_once_a_day_after_the_dig(): void
    {
        $classics = collect(app(Schedule::class)->events())->sole(fn (Event $event) => str_contains($event->command, 'oof:classics:score'));

        $this->assertSame('20 5 * * *', $classics->expression);
        $this->assertTrue($classics->withoutOverlapping);
    }

    public function test_imports_openf1_hourly_after_the_jolpica_import_and_before_normalizing(): void
    {
        $import = collect(app(Schedule::class)->events())->sole(fn (Event $event) => str_contains($event->command, 'oof:import --source=openf1'));

        $this->assertSame('15 * * * *', $import->expression);
        $this->assertTrue($import->withoutOverlapping);
    }

    public function test_unlocks_achievements_hourly_after_normalizing(): void
    {
        $achievements = collect(app(Schedule::class)->events())->sole(fn (Event $event) => str_contains($event->command, 'oof:achievements --changed --stale'));

        $this->assertSame('50 * * * *', $achievements->expression);
        $this->assertTrue($achievements->withoutOverlapping);
    }

    public function test_reads_tyre_nominations_daily_only_once_enabled(): void
    {
        $nominations = collect(app(Schedule::class)->events())->sole(fn (Event $event) => str_contains($event->command, 'oof:tyre-nominations'));

        $this->assertSame('20 9 * * *', $nominations->expression);
        $this->assertTrue($nominations->withoutOverlapping);

        config(['fia.tyre_nominations_enabled' => false]);
        $this->assertFalse($nominations->filtersPass($this->app));

        config(['fia.tyre_nominations_enabled' => true]);
        $this->assertTrue($nominations->filtersPass($this->app));
    }

    public function test_reads_pirelli_suggestions_daily_only_once_enabled(): void
    {
        $suggestions = collect(app(Schedule::class)->events())->sole(fn (Event $event) => str_contains($event->command, 'oof:pirelli-suggestions'));

        $this->assertSame('40 8 * * *', $suggestions->expression);
        $this->assertTrue($suggestions->withoutOverlapping);
        $this->assertFalse($suggestions->filtersPass($this->app));

        config(['pirelli.suggestions_enabled' => true]);
        $this->assertTrue($suggestions->filtersPass($this->app));
    }
}
