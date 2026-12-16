<?php

namespace App\Http\Controllers;

use App\Enums\LeaderboardSort;
use App\Models\Season;
use App\Support\Leaderboard\Leaderboard;
use App\Support\Races\RaceCalendar;
use App\Support\Races\TrackTime;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The leaderboard (/leaderboard for the current season, /leaderboard/{year}
 * for an archive season, which shows its final standings): the OOFscore
 * podium, every driver of the season sorted by ?sort= (OOFscore, stamps,
 * glorious or oofs) and the biggest climber and faller of the latest round.
 */
class LeaderboardController extends Controller
{
    public function index(Request $request): View
    {
        return $this->board(RaceCalendar::currentYear(), LeaderboardSort::fromQuery($request->query('sort')));
    }

    public function season(Request $request, int $year): View|RedirectResponse
    {
        abort_unless(RaceCalendar::isServed($year), 404);

        $sort = LeaderboardSort::fromQuery($request->query('sort'));

        if ($year === RaceCalendar::currentYear()) {
            return redirect()->to(Leaderboard::url($year, $sort));
        }

        return $this->board($year, $sort);
    }

    private function board(int $year, LeaderboardSort $sort): View
    {
        $season = Season::query()->where('year', $year)->first();
        $board = Leaderboard::for($year, $season);
        $round = $board->latestRound;
        $years = RaceCalendar::years();
        $position = array_search($year, $years, true);

        return view('leaderboard.index', [
            'year' => $year,
            'board' => $board,
            'sort' => $sort,
            'rows' => $board->sorted($sort),
            'text' => config("leaderboard.seasons.{$year}") ?? config('leaderboard.default_text'),
            'afterRound' => $round === null ? 'before round 1' : 'after round '.$round->round_number,
            'place' => $round === null ? null : TrackTime::place($round),
            'previousYear' => $years[$position - 1] ?? null,
            'nextYear' => $years[$position + 1] ?? null,
            'climber' => $board->biggestClimber(),
            'faller' => $board->biggestFaller(),
        ]);
    }
}
