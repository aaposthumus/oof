<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Models\Driver;
use App\Models\Season;
use App\Support\Cast\AroundDriver;
use App\Support\Cast\CastDriver;
use App\Support\Cast\CastSeason;
use App\Support\Cast\DriverDirectory;
use App\Support\Cast\DriverSeason;
use App\Support\Cast\LineupEntry;
use App\Support\Cast\PreSelectedRacer;
use App\Support\Cast\SeasonLineup;
use App\Support\Cast\SeasonStandings;
use App\Support\Cast\TrophyCabinet;
use App\Support\Races\Artwork;
use App\Support\Races\RaceCalendar;
use App\Support\Races\StampLocks;
use App\Support\Races\StampView;
use App\Support\Races\TrackTime;
use App\Support\StampBook\StampBook;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The Cast page (/cast: the current season's drivers as a character select
 * screen, and the supporting cast), a season's drivers (/cast/{year}) and
 * the driver pages
 * (/cast/{nickname}/{year?}: hero, trophy cabinet, season timeline and the
 * drivers around him). A driver not yet revealed has no page.
 */
class CastController extends Controller
{
    public function __construct(
        private readonly StampLocks $locks,
        private readonly StampView $stamps,
    ) {}

    public function index(): View
    {
        $season = CastSeason::current();
        $lineup = $season === null ? null : SeasonLineup::for($season, upcomingNumbers: true);

        return $this->castPage($season, $lineup?->grid() ?? collect(), RaceCalendar::currentYear());
    }

    /**
     * The drivers who raced in a season and have a nickname, as the Cast
     * page shows them. The upcoming season is /cast itself.
     */
    public function season(int $year): View|RedirectResponse
    {
        abort_unless(RaceCalendar::isServed($year), 404);

        if ($year === RaceCalendar::currentYear()) {
            return redirect()->route('cast');
        }

        $season = Season::query()->where('year', $year)->first();
        abort_if($season === null, 404);

        $racers = SeasonLineup::for($season)->entries
            ->filter(fn (LineupEntry $entry): bool => ! ($entry->isReserve && $entry->roundsRaced === 0)
                && $entry->driver->currentNickname() !== null)
            ->values();

        return $this->castPage($season, $racers, $year);
    }

    public function driver(Request $request, string $slug, ?int $year = null): View|RedirectResponse
    {
        $driver = DriverDirectory::find($slug);
        abort_if($driver === null || ! $driver->isRevealed(), 404);

        $years = DriverDirectory::years($driver);
        abort_if($years === [] || ($year !== null && ! in_array($year, $years, true)), 404);

        if ($slug !== $driver->castSlug()) {
            return redirect()->route('cast.driver', array_filter(['slug' => $driver->castSlug(), 'year' => $year]), 301);
        }

        $castYear = CastSeason::current()?->year;
        $year ??= in_array($castYear, $years, true) ? $castYear : max($years);

        return view('cast.driver', $this->driverPage($driver, $year, $years, $request->query('sort') === TrophyCabinet::SORT_TIER ? TrophyCabinet::SORT_TIER : TrophyCabinet::SORT_EARNED));
    }

    /**
     * @param  Collection<int, LineupEntry>  $entries  The drivers to show, in roster order
     * @param  int  $switcherYear  The season the switcher shows (the upcoming one on /cast, even while an earlier season stands in for it)
     */
    private function castPage(?Season $season, Collection $entries, int $switcherYear): View
    {
        $now = CarbonImmutable::now();
        $standings = $season === null ? null : SeasonStandings::for($season);
        $selected = $season === null ? null : PreSelectedRacer::pick($entries, $season, $standings, $now);
        $characters = Character::query()->shown($now)->get();
        $years = CastSeason::years();
        $position = array_search($switcherYear, $years, true);

        return view('cast.index', [
            'year' => $season?->year,
            'switcherYear' => $switcherYear,
            'previousYear' => $years[$position - 1] ?? null,
            'nextYear' => $years[$position + 1] ?? null,
            'text' => config('cast.seasons.'.$season?->year) ?? config('cast.default_text'),
            'drivers' => $entries->map(fn (LineupEntry $entry): CastDriver => CastDriver::fromLineup($entry, $season->year, withTeam: $season->year === $switcherYear)),
            'teamsOnPicks' => $switcherYear !== RaceCalendar::currentYear(),
            'selectedId' => $selected?->driver->id,
            'driverCount' => $entries->reject(fn (LineupEntry $entry): bool => $entry->isReserve)->count(),
            'reserveCount' => $entries->filter(fn (LineupEntry $entry): bool => $entry->isReserve)->count(),
            'presenters' => $characters->filter(fn (Character $character): bool => $character->isPresenter())->values(),
            'supporting' => $characters->reject(fn (Character $character): bool => $character->isPresenter())->values(),
        ]);
    }

    /**
     * @param  list<int>  $years
     * @return array<string, mixed>
     */
    private function driverPage(Driver $driver, int $year, array $years, string $sort): array
    {
        $now = CarbonImmutable::now();
        $season = Season::query()->where('year', $year)->firstOrFail();
        $lineup = SeasonLineup::for($season);
        $entry = $lineup->find($driver->id);
        abort_if($entry === null, 404);

        $standings = SeasonStandings::for($season);
        $cast = CastDriver::fromLineup($entry, $year);
        $data = DriverSeason::build($driver, $entry, $this->locks, $this->stamps, $now);
        $position = $standings->position($driver->id);
        $previousPosition = $standings->previousPosition($driver->id);
        $index = array_search($year, $years, true);

        return [
            'driver' => $driver,
            'cast' => $cast,
            'year' => $year,
            'slug' => $driver->castSlug(),
            'previousYear' => $years[$index - 1] ?? null,
            'nextYear' => $years[$index + 1] ?? null,
            'motto' => $driver->currentNickname()?->motto,
            'headshotFallback' => Artwork::driverHeadshot($driver, $year),
            'afterRound' => $standings->latestRound,
            'afterPlace' => $standings->latestRound === null ? null : TrackTime::place($standings->latestRound),
            'position' => $position,
            'previousPosition' => $previousPosition,
            'points' => $standings->points($driver->id),
            'gained' => $standings->previous->isEmpty() ? $standings->points($driver->id) : $standings->gained($driver->id),
            'cabinet' => TrophyCabinet::of($data->stamps->values(), $sort),
            'perShelf' => (int) config('cast.stands_per_shelf'),
            'season' => $data,
            'around' => AroundDriver::for($entry, $lineup, $standings)->map(fn (array $card): array => [
                ...$card,
                'cast' => CastDriver::fromLineup($card['entry'], $year),
                'points' => $standings->points($card['entry']->driver->id),
            ]),
            'stampBookUrl' => StampBook::url($year, $driver->castSlug()),
        ];
    }
}
