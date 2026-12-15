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
use App\Support\Races\StampLocks;
use App\Support\Races\StampView;
use App\Support\Races\TrackTime;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * The Cast page (/cast: the current season's drivers as a character select
 * screen, and the supporting cast) and the driver pages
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
        $now = CarbonImmutable::now();
        $season = CastSeason::current();
        $lineup = $season === null ? null : SeasonLineup::for($season);
        $grid = $lineup?->grid() ?? collect();
        $standings = $season === null ? null : SeasonStandings::for($season);
        $selected = $season === null ? null : PreSelectedRacer::pick($grid, $season, $standings, $now);
        $characters = Character::query()->shown($now)->get();

        return view('cast.index', [
            'year' => $season?->year,
            'text' => config('cast.seasons.'.$season?->year) ?? config('cast.default_text'),
            'drivers' => $grid->map(fn (LineupEntry $entry): CastDriver => CastDriver::fromLineup($entry, $season->year)),
            'selectedId' => $selected?->driver->id,
            'driverCount' => $grid->reject(fn (LineupEntry $entry): bool => $entry->isReserve)->count(),
            'reserveCount' => $grid->filter(fn (LineupEntry $entry): bool => $entry->isReserve)->count(),
            'presenters' => $characters->filter(fn (Character $character): bool => $character->isPresenter())->values(),
            'supporting' => $characters->reject(fn (Character $character): bool => $character->isPresenter())->values(),
        ]);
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
            'headshotFallback' => Artwork::driverHeadshot($driver),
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
            'stampBookUrl' => (Route::has('stamp-book') ? route('stamp-book') : url('/stamp-book')).'?driver='.$driver->castSlug(),
        ];
    }
}
