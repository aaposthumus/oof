<?php

namespace App\Http\Controllers;

use App\Achievements\Stamps\StampArt;
use App\Enums\WeekendGroup;
use App\Enums\WeekendState;
use App\Models\AchievementAward;
use App\Models\RaceSession;
use App\Models\Round;
use App\Support\Races\Artwork;
use App\Support\Races\Earner;
use App\Support\Races\FlagWaver;
use App\Support\Races\RaceCalendar;
use App\Support\Races\RaceFacts;
use App\Support\Races\RacesOverview;
use App\Support\Races\RoundStamps;
use App\Support\Races\StampEarning;
use App\Support\Races\StampLocks;
use App\Support\Races\StampOfTheWeekend;
use App\Support\Races\TrackTime;
use App\Support\Races\Weekend;
use App\Support\Races\WeekendLeaderboard;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/**
 * The Races overview (/races for the current season, /races/{year} for an
 * archive season) and the race page (/races/{year}/{slug}).
 */
class RacesController extends Controller
{
    public function __construct(
        private readonly RaceCalendar $calendar,
        private readonly StampLocks $locks,
        private readonly StampOfTheWeekend $picker,
        private readonly StampArt $art,
    ) {}

    public function index(): View
    {
        return $this->overview(RaceCalendar::currentYear());
    }

    public function season(int $year): View|RedirectResponse
    {
        abort_unless(RaceCalendar::isServed($year), 404);

        if ($year === RaceCalendar::currentYear()) {
            return redirect()->route('races');
        }

        return $this->overview($year);
    }

    public function show(int $year, string $slug): View
    {
        abort_unless(RaceCalendar::isServed($year), 404);

        $round = $this->calendar->findRound($year, $slug);
        abort_if($round === null, 404);

        $now = CarbonImmutable::now();
        $rounds = $this->calendar->rounds($round->season);
        $round = $rounds->firstWhere('id', $round->id);
        $weekend = new Weekend($round);
        $state = $weekend->state($now);
        $seasonAwards = RoundStamps::seasonAwards($round->season);
        $stamps = RoundStamps::forRound($round, $seasonAwards, $this->locks);
        $stampOfTheWeekend = $state === WeekendState::Finished ? $this->picker->pick($round, $seasonAwards) : null;
        $sotwEarner = $stampOfTheWeekend === null ? null : Earner::of($stampOfTheWeekend);
        $index = $rounds->search(fn (Round $candidate): bool => $candidate->id === $round->id);

        return view('races.show', [
            'round' => $round,
            'weekend' => $weekend,
            'state' => $state,
            'isArchive' => RaceCalendar::isArchive($year),
            'previous' => $index > 0 ? $rounds[$index - 1] : null,
            'next' => $rounds[$index + 1] ?? null,
            'story' => null,
            'headline' => RaceFacts::headline($weekend, $stamps, $now),
            'sentence' => RaceFacts::sentence($weekend, $stamps, $now, $sotwEarner?->label),
            'backdrop' => Artwork::backdrop($round),
            'diorama' => Artwork::diorama($round),
            'flagWaver' => [
                'revealed' => FlagWaver::isRevealed($weekend, $now),
                'revealsAt' => FlagWaver::revealsAt($weekend),
                'image' => Artwork::flagWaver($round),
                'flag' => Artwork::flagOnPole($round),
                'name' => FlagWaver::name($round),
            ],
            'stampOfTheWeekend' => $stampOfTheWeekend === null ? null : [
                'stamp' => $this->stamp($stampOfTheWeekend, $stamps->isLocked($stampOfTheWeekend)),
                'earner' => $sotwEarner,
                'earnings' => $stamps->awards
                    ->where('achievement_id', $stampOfTheWeekend->achievement_id)
                    ->map(fn (AchievementAward $award): StampEarning => StampEarning::of($award))
                    ->values(),
            ],
            'groups' => collect($weekend->groups())->map(fn (WeekendGroup $group): array => [
                'group' => $group,
                'eyebrow' => $this->groupEyebrow($weekend, $group),
                'count' => $stamps->countIn($group),
                'ended' => $weekend->groupHasEnded($group, $now),
                'tiles' => $stamps->tiles($group)->map(fn ($tile): array => [
                    'tile' => $tile,
                    'stamp' => $this->stamp($tile->earnings->first()->award, $tile->locked),
                ]),
            ]),
            'leaderboard' => $state === WeekendState::Finished ? app(WeekendLeaderboard::class)->top($round, $stamps->awards) : collect(),
            'leaderboardUrl' => Route::has('leaderboard') ? route('leaderboard') : url('/leaderboard'),
        ]);
    }

    private function overview(int $year): View
    {
        $now = CarbonImmutable::now();
        $season = $this->calendar->season($year);
        $rounds = $this->calendar->rounds($season);
        $overview = new RacesOverview($rounds->map(fn (Round $round): Weekend => new Weekend($round)), $now);
        $seasonAwards = RoundStamps::seasonAwards($season);
        $counts = $seasonAwards->countBy('round_id');
        $top = $overview->topSpot();
        $finished = $overview->finished()->map(function (Weekend $weekend) use ($seasonAwards, $counts): array {
            $pick = $this->picker->pick($weekend->round, $seasonAwards);

            return [
                'weekend' => $weekend,
                'url' => RaceCalendar::roundUrl($weekend->round),
                'backdrop' => Artwork::backdrop($weekend->round),
                'stamps' => $counts[$weekend->round->id] ?? 0,
                'stamp' => $pick === null ? null : $this->stamp($pick, $this->locks->isLocked($pick->achievement_id, $weekend->round->season->year)),
            ];
        });
        $years = RaceCalendar::years();
        $position = array_search($year, $years, true);

        return view('races.index', [
            'year' => $year,
            'text' => RaceCalendar::seasonText($year),
            'total' => $rounds->count(),
            'done' => $finished->count(),
            'previousYear' => $years[$position - 1] ?? null,
            'nextYear' => $years[$position + 1] ?? null,
            'top' => $top === null ? null : [
                'weekend' => $top,
                'state' => $overview->topSpotState(),
                'url' => RaceCalendar::roundUrl($top->round),
                'chips' => $overview->chips($top),
                'nextUp' => $overview->nextUp($top),
                'stampsSoFar' => $counts[$top->round->id] ?? 0,
            ],
            'finished' => $finished,
            'finishedStamps' => $finished->sum('stamps'),
            'stillToCome' => $overview->stillToCome(),
        ]);
    }

    /**
     * What the stamp component needs for an award's stamp: name, tier,
     * shelf, art (never for a locked stamp) and the overlay's earnings.
     *
     * @return array{key: string, name: string, tier: string|null, shelf: string, locked: bool, image: string|null, srcset: string|null, description: string|null}
     */
    private function stamp(AchievementAward $award, bool $locked): array
    {
        $achievement = $award->achievement;
        $hasArt = ! $locked && $this->art->pathFor($achievement) !== null;
        $url = fn (int $width): string => route('stamps.public', ['achievement' => $achievement->key, 'width' => $width]);

        return [
            'key' => $achievement->key,
            'name' => $achievement->name,
            'tier' => $award->tier?->value,
            'shelf' => $award->shelf->value,
            'locked' => $locked,
            'image' => $hasArt ? $url(480) : null,
            'srcset' => $hasArt ? $url(240).' 240w, '.$url(480).' 480w, '.$url(800).' 800w' : null,
            'description' => $locked ? null : $achievement->description,
        ];
    }

    /**
     * "Friday · FP1–FP3", "Saturday", "Sunday".
     */
    private function groupEyebrow(Weekend $weekend, WeekendGroup $group): string
    {
        $sessions = $weekend->sessionsOf($group);
        $start = $weekend->groupStartsAt($group);
        $day = $start === null ? '' : TrackTime::local($weekend->round, $start)->format('l');

        if ($group !== WeekendGroup::Practice || $sessions->count() < 2) {
            return $day;
        }

        /** @var Collection<int, RaceSession> $sessions */
        return $day.' · '.$sessions->first()->type->label().'–'.$sessions->last()->type->label();
    }
}
