<?php

namespace Tests\Feature\Normalizers\Jolpica;

use App\Enums\DriverMatchStatus;
use App\Enums\OpenF1MatchStatus;
use App\Enums\SessionType;
use App\Filament\Resources\UnmatchedDrivers\Pages\ListUnmatchedDrivers;
use App\Filament\Tasks\TaskList;
use App\Models\Driver;
use App\Models\DriverEntry;
use App\Models\RaceSession;
use App\Models\RawResponse;
use App\Models\Result;
use App\Models\Round;
use App\Models\UnmatchedDriver;
use App\Models\User;
use App\Normalizers\Jolpica\Support\CoreResolver;
use App\Normalizers\NormalizationRunner;
use App\Normalizers\OpenF1\Support\DriverMatcher;
use App\Support\Races\PublicNickname;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * A driver is his Jolpica driverId, never his racing number: a number
 * change keeps him one driver, a reused number never merges two, and an
 * import never creates a driver it does not know.
 */
class DriverIdentityTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @param  list<array{0: string, 1: int, 2: string, 3: string}>  $cars  driverId, number, given name, family name
     */
    private function storeResults(int $year, int $round, array $cars): RawResponse
    {
        $results = collect($cars)->values()->map(fn (array $car, int $index): array => [
            'number' => (string) $car[1],
            'position' => (string) ($index + 1),
            'positionText' => (string) ($index + 1),
            'points' => '0',
            'Driver' => ['driverId' => $car[0], 'permanentNumber' => (string) $car[1], 'givenName' => $car[2], 'familyName' => $car[3], 'dateOfBirth' => '2000-01-01', 'nationality' => 'British'],
            'Constructor' => ['constructorId' => 'haas', 'name' => 'Haas F1 Team', 'nationality' => 'American'],
            'grid' => (string) ($index + 1),
            'laps' => '50',
            'status' => 'Finished',
        ])->all();

        return RawResponse::create([
            'source' => 'jolpica',
            'endpoint' => 'results',
            'request_key' => "jolpica:results:{$year}:{$round}:0",
            'url' => "https://api.jolpi.ca/ergast/f1/{$year}/{$round}/results.json",
            'parameters' => ['season' => $year, 'round' => $round, 'offset' => 0],
            'season' => $year,
            'round' => $round,
            'http_status' => 200,
            'payload' => ['MRData' => ['offset' => '0', 'RaceTable' => ['Races' => [[
                'season' => (string) $year,
                'round' => (string) $round,
                'raceName' => 'Testing Grand Prix',
                'Circuit' => ['circuitId' => 'testing', 'circuitName' => 'Testing Circuit', 'Location' => ['locality' => 'Testing', 'country' => 'Nowhere']],
                'date' => "{$year}-05-0{$round}",
                'time' => '13:00:00Z',
                'Results' => $results,
            ]]]]],
            'fetched_at' => now(),
        ]);
    }

    private function normalize(int ...$years): void
    {
        app(CoreResolver::class)->flush();
        app(NormalizationRunner::class)->run(years: $years, source: 'jolpica');
    }

    private function raceEntry(string $driverId, int $year): DriverEntry
    {
        return DriverEntry::query()
            ->whereHas('driver', fn ($drivers) => $drivers->where('jolpica_driver_id', $driverId))
            ->whereHas('raceSession', fn ($sessions) => $sessions->where('type', SessionType::Race)->whereRelation('round.season', 'year', $year))
            ->sole();
    }

    public function test_a_number_change_between_seasons_keeps_one_driver_with_the_number_of_each_season(): void
    {
        $verstappen = Driver::factory()->create(['jolpica_driver_id' => 'max_verstappen', 'given_name' => 'Max', 'family_name' => 'Verstappen']);
        $this->storeResults(2024, 1, [['max_verstappen', 1, 'Max', 'Verstappen']]);
        $this->storeResults(2026, 1, [['max_verstappen', 3, 'Max', 'Verstappen']]);

        $this->normalize(2024, 2026);

        $this->assertSame(1, Driver::count());
        $this->assertSame(1, $this->raceEntry('max_verstappen', 2024)->car_number);
        $this->assertSame(3, $this->raceEntry('max_verstappen', 2026)->car_number);
        $this->assertSame(1, $verstappen->numberIn(2024));
        $this->assertSame(3, $verstappen->numberIn(2026));
        $this->assertSame(3, $verstappen->numberIn());
        $this->assertSame('No. 1', PublicNickname::for($verstappen, CarbonImmutable::parse('2024-05-01')));
        $this->assertSame('No. 3', PublicNickname::for($verstappen, CarbonImmutable::parse('2026-05-01')));
        $this->assertSame(0, UnmatchedDriver::count());
    }

    public function test_a_reused_number_stays_two_drivers_and_openf1_reads_it_through_the_seasons_table(): void
    {
        $bearman = Driver::factory()->create(['jolpica_driver_id' => 'bearman', 'given_name' => 'Oliver', 'family_name' => 'Bearman', 'code' => 'BEA']);
        $hirakawa = Driver::factory()->create(['jolpica_driver_id' => 'ryo_hirakawa', 'given_name' => 'Ryo', 'family_name' => 'Hirakawa', 'code' => null]);
        $this->storeResults(2024, 1, [['bearman', 50, 'Oliver', 'Bearman']]);
        $this->storeResults(2026, 1, [['ryo_hirakawa', 50, 'Ryo', 'Hirakawa'], ['bearman', 87, 'Oliver', 'Bearman']]);

        $this->normalize(2024, 2026);

        $this->assertSame(2, Driver::count());
        $this->assertSame($bearman->id, $this->raceEntry('bearman', 2024)->driver_id);
        $this->assertSame($hirakawa->id, $this->raceEntry('ryo_hirakawa', 2026)->driver_id);
        $this->assertSame([50, 87], [$bearman->numberIn(2024), $bearman->numberIn(2026)]);
        $this->assertSame([null, 50], [$hirakawa->numberIn(2024), $hirakawa->numberIn(2026)]);

        // OpenF1 gives only the number: a 2026 practice car 50 in a round
        // Jolpica has no entries for is read through the 2026 roster.
        config(['openf1.teams' => [['name' => 'Haas F1 Team', 'constructor' => 'haas']], 'openf1.driver_overrides' => []]);
        $round = Round::factory()->for($hirakawa->seasonDrivers()->sole()->season)->create(['round_number' => 2]);
        $practice = RaceSession::factory()->for($round)->create(['type' => SessionType::Practice1])->load('round.season');

        $match = app(DriverMatcher::class)->match($practice, [
            'driver_number' => 50, 'name_acronym' => 'HIR', 'first_name' => 'Ryo', 'last_name' => 'Hirakawa',
            'full_name' => 'Ryo HIRAKAWA', 'team_name' => 'Haas F1 Team',
        ]);

        $this->assertSame(OpenF1MatchStatus::Matched, $match->status);
        $this->assertSame($hirakawa->id, $match->driver->id);
        $this->assertSame(50, $match->entry->car_number);
    }

    public function test_an_unknown_driver_in_an_import_is_skipped_logged_and_listed_until_matched(): void
    {
        $this->assertFalse(config('jolpica.create_unknown_drivers'));
        Log::spy();
        $hamilton = Driver::factory()->create(['jolpica_driver_id' => 'hamilton', 'given_name' => 'Lewis', 'family_name' => 'Hamilton']);
        $this->storeResults(2027, 1, [['hamilton', 44, 'Lewis', 'Hamilton'], ['new_kid', 77, 'Nova', 'Kidd']]);

        $this->normalize(2027);

        $this->assertSame(1, Driver::count());
        $this->assertSame(1, Result::count());
        $this->assertSame($hamilton->id, $this->raceEntry('hamilton', 2027)->driver_id);

        $unmatched = UnmatchedDriver::sole();
        $this->assertSame(['new_kid', 'Nova Kidd', [2027], DriverMatchStatus::NeedsMatching], [$unmatched->jolpica_driver_id, $unmatched->name(), $unmatched->seasons, $unmatched->status]);
        Log::shouldHaveReceived('warning')->withArgs(fn (string $message): bool => str_contains($message, 'Skipped Jolpica driver new_kid'))->once();

        $tasks = app(TaskList::class)->tasks(CarbonImmutable::now())->where('type', 'driver_match');
        $this->assertCount(1, $tasks);
        $this->assertStringContainsString('Nova Kidd (new_kid, 2027)', $tasks->first()->reason);

        // Normalizing again changes nothing until a person decides.
        $this->normalize(2027);
        $this->assertSame([1, 1, 1], [Driver::count(), Result::count(), UnmatchedDriver::count()]);
    }

    public function test_linking_an_unknown_driver_id_brings_his_rows_in_under_the_existing_driver(): void
    {
        $this->signIn();
        $antonelli = Driver::factory()->create(['jolpica_driver_id' => 'antonelli', 'given_name' => 'Andrea Kimi', 'family_name' => 'Antonelli']);
        $this->storeResults(2027, 1, [['andrea_kimi_antonelli', 12, 'Andrea Kimi', 'Antonelli']]);
        $this->normalize(2027);
        $unmatched = UnmatchedDriver::sole();

        Livewire::test(ListUnmatchedDrivers::class)
            ->assertCanSeeTableRecords([$unmatched])
            ->callTableAction('link', $unmatched, ['driver_id' => $antonelli->id])
            ->assertHasNoTableActionErrors();

        $this->assertSame([DriverMatchStatus::Linked, $antonelli->id], [$unmatched->fresh()->status, $unmatched->fresh()->driver_id]);
        $this->assertNull(RawResponse::sole()->normalized_at);

        $this->normalize(2027);

        $entry = $this->raceEntry('antonelli', 2027);
        $this->assertSame([1, 12], [Driver::count(), $entry->car_number]);
        $this->assertSame('antonelli', $antonelli->fresh()->jolpica_driver_id);
        $this->assertSame($entry->id, app(CoreResolver::class)->entryIdsByJolpicaDriver($entry->raceSession)['andrea_kimi_antonelli']);
        $this->assertCount(0, app(TaskList::class)->tasks(CarbonImmutable::now())->where('type', 'driver_match'));
    }

    public function test_confirming_an_unknown_driver_as_new_creates_him_and_brings_his_rows_in(): void
    {
        $this->signIn();
        $this->storeResults(2027, 1, [['new_kid', 77, 'Nova', 'Kidd']]);
        $this->normalize(2027);
        $unmatched = UnmatchedDriver::sole();

        Livewire::test(ListUnmatchedDrivers::class)
            ->callTableAction('confirmNew', $unmatched)
            ->assertHasNoTableActionErrors();

        $driver = Driver::sole();
        $this->assertSame(['new_kid', 'Nova', 'Kidd'], [$driver->jolpica_driver_id, $driver->given_name, $driver->family_name]);
        $this->assertSame(DriverMatchStatus::ConfirmedNew, $unmatched->fresh()->status);

        $this->normalize(2027);

        $this->assertSame([1, 77], [Driver::count(), $this->raceEntry('new_kid', 2027)->car_number]);
    }

    private function signIn(): void
    {
        config(['admin.emails' => ['admin@example.com']]);
        $this->actingAs(User::factory()->create(['email' => 'admin@example.com']));
        Filament::setCurrentPanel('nimda');
    }
}
