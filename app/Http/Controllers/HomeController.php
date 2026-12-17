<?php

namespace App\Http\Controllers;

use App\Enums\HeadlineKind;
use App\Models\AchievementAward;
use App\Models\Round;
use App\Support\Headlines\RaceStory;
use App\Support\Home\HomeTop;
use App\Support\Leaderboard\Leaderboard;
use App\Support\Races\Artwork;
use App\Support\Races\Earner;
use App\Support\Races\RaceCalendar;
use App\Support\Races\RaceFacts;
use App\Support\Races\RoundStamps;
use App\Support\Races\StampEarning;
use App\Support\Races\StampLocks;
use App\Support\Races\StampOfTheWeekend;
use App\Support\Races\StampTile;
use App\Support\Races\StampView;
use App\Support\Races\Weekend;
use App\Support\RevealCountdown;
use App\Support\SocialLinks;
use App\Support\StampBook\StampBook;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;

/**
 * "/": the pre-launch holding page until the site goes live
 * (config oof.site_live), the home page after. Before launch the home page
 * is on /home (behind site.live); once live, /home redirects to "/".
 *
 * The home page, for the current season: the top (the outcome of the last
 * race or the preview of the next round, see HomeTop), the new stamps of
 * the weekend, the leaderboard's top 5 and the Stamp Book progress.
 */
class HomeController extends Controller
{
    /**
     * Stamp cards under "New stamps this weekend": the highest tiers first,
     * the rest are on the race page.
     */
    public const int CARDS = 10;

    public function __construct(
        private readonly RaceCalendar $calendar,
        private readonly StampLocks $locks,
        private readonly StampOfTheWeekend $picker,
        private readonly StampView $stamps,
        private readonly RaceStory $story,
    ) {}

    public function index(): View
    {
        if (config('oof.site_live')) {
            return $this->home();
        }

        return view('holding', [
            'countdown' => RevealCountdown::fromConfig(),
            'socialLinks' => SocialLinks::enabled(),
        ]);
    }

    public function page(): View|RedirectResponse
    {
        if (config('oof.site_live')) {
            return redirect()->route('home');
        }

        return $this->home();
    }

    private function home(): View
    {
        $now = CarbonImmutable::now();
        $year = RaceCalendar::currentYear();
        $season = $this->calendar->season($year);
        $weekends = $this->calendar->rounds($season)->map(fn (Round $round): Weekend => new Weekend($round))->values();
        $top = HomeTop::at($weekends, $now);
        $seasonAwards = RoundStamps::seasonAwards($season);
        $board = Leaderboard::for($year, $season);
        $book = StampBook::for($year, $season, $this->locks, $this->stamps);

        return view('home', [
            'year' => $year,
            'top' => $top->weekend === null ? null : $this->top($top, $seasonAwards, $now),
            'newStamps' => $top->stampsWeekend === null ? null : $this->newStamps($top, $seasonAwards),
            'board' => $board,
            'afterRound' => $board->latestRound === null ? 'Before round 1' : 'After round '.$board->latestRound->round_number,
            'leaderboardUrl' => Leaderboard::url($year),
            'book' => ['unlocked' => $book->unlocked(), 'total' => $book->total(), 'url' => StampBook::url($year)],
        ]);
    }

    /**
     * The top: the round, its facts line as on the race page, the backdrop,
     * and the stamp of the weekend (outcome) or the countdown (preview).
     *
     * @param  Collection<int, AchievementAward>  $seasonAwards
     * @return array<string, mixed>
     */
    private function top(HomeTop $top, $seasonAwards, CarbonImmutable $now): array
    {
        $weekend = $top->weekend;
        $round = $weekend->round;
        $stamps = RoundStamps::forRound($round, $seasonAwards, $this->locks);
        $pick = $top->isPreview ? null : $this->picker->pick($round, $seasonAwards);
        $earner = $pick === null ? null : Earner::of($pick);

        return [
            'weekend' => $weekend,
            'round' => $round,
            'isPreview' => $top->isPreview,
            'state' => $weekend->state($now),
            'url' => RaceCalendar::roundUrl($round),
            'story' => $this->story->for($round, $top->isPreview ? HeadlineKind::Preview : HeadlineKind::Outcome),
            'headline' => RaceFacts::headline($weekend, $stamps, $now),
            'sentence' => RaceFacts::sentence($weekend, $stamps, $now, $earner?->label),
            'backdrop' => Artwork::backdrop($round),
            'stampOfTheWeekend' => $pick === null ? null : [
                'stamp' => $this->stamps->of($pick, $stamps->isLocked($pick)),
                'earner' => $earner,
                'earnings' => $stamps->awards
                    ->where('achievement_id', $pick->achievement_id)
                    ->map(fn (AchievementAward $award): StampEarning => StampEarning::of($award))
                    ->values(),
            ],
        ];
    }

    /**
     * The stamps of the top round so far, or of the last race before the
     * weekend's first session: one card per stamp type.
     *
     * @param  Collection<int, AchievementAward>  $seasonAwards
     * @return array<string, mixed>
     */
    private function newStamps(HomeTop $top, $seasonAwards): array
    {
        $round = $top->stampsWeekend->round;
        $stamps = RoundStamps::forRound($round, $seasonAwards, $this->locks);

        return [
            'round' => $round,
            'isLastTimeOut' => $top->isLastTimeOut,
            'count' => $stamps->count(),
            'url' => RaceCalendar::roundUrl($round),
            'more' => max(0, $stamps->weekendTiles()->count() - self::CARDS),
            'cards' => $stamps->weekendTiles()->take(self::CARDS)->map(fn (StampTile $tile): array => [
                'tile' => $tile,
                'stamp' => $this->stamps->of($tile->earnings->first()->award, $tile->locked),
            ]),
        ];
    }
}
