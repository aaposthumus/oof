<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jolpica, with the current season's lap times: laps led come from them, and Led Astray and Clean Sweep wait for them.
Schedule::command('oof:import --recent-laps')
    ->hourly()
    ->withoutOverlapping(720)
    ->appendOutputTo(storage_path('logs/import.log'));

// Session data, fetched again at moments after each session ends (config openf1.refetch_after_minutes).
Schedule::command('oof:import --source=openf1')
    ->hourlyAt(15)
    ->withoutOverlapping(240)
    ->appendOutputTo(storage_path('logs/import-openf1.log'));

// OpenF1 fills in pit stop times weeks late, after the responses went final: midweek, the pit data of the
// last 8 weeks' races and sprints that are not fully timed is fetched again and normalized, before the :50
// achievements run re-decides what changed. 03:35 UTC is 04:35 in Amsterdam in winter, 05:35 in summer.
Schedule::command('oof:import:stop-times')
    ->weeklyOn(3, '03:35')
    ->withoutOverlapping(120)
    ->appendOutputTo(storage_path('logs/stop-times.log'));

Schedule::command('oof:normalize --laps')
    ->hourlyAt(30)
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/normalize.log'));

// After the 04:00 import and the 04:30 normalize.
Schedule::command('oof:dig')
    ->dailyAt('04:50')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/dig.log'));

// OOF Classics scores, from the candidates of the 04:50 dig and the awards of the 04:50 achievements run.
Schedule::command('oof:classics:score')
    ->dailyAt('05:20')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/classics.log'));

// After normalize at :30: sessions with new data, pending awards that have become final,
// and what was decided on an older catalogue version or before a surprise window changed.
Schedule::command('oof:achievements --changed --stale')
    ->hourlyAt(50)
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/achievements.log'));

// Race headlines (Claude), after the :50 achievements run: the preview when the top of Home switches to it,
// the outcome once the race's awards are final, and again when they change.
Schedule::command('oof:headlines')
    ->hourlyAt(55)
    ->withoutOverlapping(60)
    ->appendOutputTo(storage_path('logs/headlines.log'));

// Approved nickname evolutions take effect on their own (off-season) date.
Schedule::command('oof:nicknames:evolve')
    ->dailyAt('00:10')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/nicknames.log'));

// Pirelli's tyre nominations from the FIA's Pirelli preview, daily in race week until found.
// Off: the FIA's terms forbid using its documents' data without consent (config/fia.php).
Schedule::command('oof:tyre-nominations')
    ->dailyAt('09:20')
    ->when(fn (): bool => config('fia.tyre_nominations_enabled'))
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/tyre-nominations.log'));

// Tyre nominations announced in Pirelli's new F1 press releases, as suggestions to confirm in the admin.
// Off: press.pirelli.com answers 403 to the production server (config/pirelli.php).
Schedule::command('oof:pirelli-suggestions')
    ->dailyAt('08:40')
    ->when(fn (): bool => config('pirelli.suggestions_enabled'))
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/pirelli-suggestions.log'));
