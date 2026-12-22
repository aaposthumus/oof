<?php

namespace App\Http\Controllers;

use App\Models\Season;
use App\Support\Oofies\OofiesSeason;
use App\Support\Races\RaceCalendar;
use App\Support\Races\StampLocks;
use App\Support\Races\StampView;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * The Oofies (/oofies for the current season, /oofies/{year} for an
 * archive season, the seasons of the Races pages, like the leaderboard):
 * the OOFscore Champion, then every Oofie of the season on the glory side
 * and the OOF side, or, before the final race, that they are still to come.
 */
class OofiesController extends Controller
{
    public function __construct(
        private readonly StampLocks $locks,
        private readonly StampView $stamps,
    ) {}

    public function index(): View
    {
        return $this->page(RaceCalendar::currentYear());
    }

    public function season(int $year): View|RedirectResponse
    {
        abort_unless(RaceCalendar::isServed($year), 404);

        if ($year === RaceCalendar::currentYear()) {
            return redirect()->to(OofiesSeason::url($year));
        }

        return $this->page($year);
    }

    private function page(int $year): View
    {
        $season = Season::query()->where('year', $year)->first();
        $years = RaceCalendar::years();
        $position = array_search($year, $years, true);

        return view('oofies.index', [
            'year' => $year,
            'oofies' => OofiesSeason::for($year, $season, $this->locks, $this->stamps),
            'text' => config("oofies.seasons.{$year}") ?? config('oofies.default_text'),
            'previousYear' => $years[$position - 1] ?? null,
            'nextYear' => $years[$position + 1] ?? null,
        ]);
    }
}
