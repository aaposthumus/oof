<?php

namespace App\Http\Controllers;

use App\Enums\AchievementShelf;
use App\Models\Driver;
use App\Models\Season;
use App\Support\Cast\CastDriver;
use App\Support\Cast\DriverDirectory;
use App\Support\Cast\LineupEntry;
use App\Support\Cast\SeasonLineup;
use App\Support\Cast\SeasonStandings;
use App\Support\Races\RaceCalendar;
use App\Support\Races\StampLocks;
use App\Support\Races\StampView;
use App\Support\StampBook\StampBook;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The Stamp Book (/stamp-book for the current season, /stamp-book/{year}
 * for an archive season): every stamp type's spot, locked or with its
 * owners. ?driver={slug} picks one driver, with the slug and redirect
 * rules of /cast/{nickname}.
 */
class StampBookController extends Controller
{
    public function __construct(
        private readonly StampLocks $locks,
        private readonly StampView $stamps,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        return $this->book($request, RaceCalendar::currentYear());
    }

    public function season(Request $request, int $year): View|RedirectResponse
    {
        abort_unless(RaceCalendar::isServed($year), 404);

        if ($year === RaceCalendar::currentYear()) {
            $slug = $request->query('driver');

            return redirect()->to(StampBook::url($year, is_string($slug) && $slug !== '' ? $slug : null));
        }

        return $this->book($request, $year);
    }

    private function book(Request $request, int $year): View|RedirectResponse
    {
        $slug = $request->query('driver');
        abort_if($slug !== null && ! is_string($slug), 404);
        $driver = null;

        if ($slug !== null && $slug !== '') {
            $driver = DriverDirectory::find($slug);
            abort_if($driver === null || ! $driver->isRevealed(), 404);

            if ($slug !== $driver->castSlug()) {
                return redirect()->to(StampBook::url($year, $driver->castSlug()), 301);
            }
        }

        $season = Season::query()->where('year', $year)->first();
        $book = StampBook::for($year, $season, $this->locks, $this->stamps);
        $picker = $this->picker($season, $year, $driver);
        $latestRound = $season === null ? null : SeasonStandings::for($season)->latestRound;
        $text = config("stamp_book.seasons.{$year}") ?? config('stamp_book.default_text');
        $years = RaceCalendar::years();
        $position = array_search($year, $years, true);

        return view('stamp-book.index', [
            'year' => $year,
            'isArchive' => RaceCalendar::isArchive($year),
            'text' => $text,
            'overline' => $text['overline'].' · '.($latestRound === null ? 'before round 1' : 'after round '.$latestRound->round_number),
            'previousYear' => $years[$position - 1] ?? null,
            'nextYear' => $years[$position + 1] ?? null,
            'driverSlug' => $driver?->castSlug(),
            'book' => $book,
            'summary' => collect(StampBook::SECTIONS)->map(fn (AchievementShelf $section): array => [
                'label' => $section->label(),
                'unlocked' => $book->unlocked($section),
                'total' => $book->total($section),
            ]),
            'spreads' => $book->pages((int) config('stamp_book.spots_per_page'))->chunk(2)->map(fn (Collection $spread): Collection => $spread->values()),
            'picker' => $picker,
            'selected' => $driver === null ? null : $picker->first(fn (CastDriver $cast): bool => $cast->driver->id === $driver->id),
            'mostShown' => (int) config('stamp_book.most_shown'),
        ]);
    }

    /**
     * The drivers of the season the picker offers, in roster order: never
     * a driver not yet revealed. A picked driver who did not race that
     * season is added at the end.
     *
     * @return Collection<int, CastDriver>
     */
    private function picker(?Season $season, int $year, ?Driver $selected): Collection
    {
        $drivers = $season === null
            ? collect()
            : SeasonLineup::for($season)->entries
                ->map(fn (LineupEntry $entry): CastDriver => CastDriver::fromLineup($entry, $year))
                ->reject(fn (CastDriver $cast): bool => $cast->hidden())
                ->values();

        if ($selected !== null && ! $drivers->contains(fn (CastDriver $cast): bool => $cast->driver->id === $selected->id)) {
            $selected->loadMissing('nicknames');
            $drivers->push(CastDriver::of($selected, null, $selected->permanent_number, $year));
        }

        return $drivers;
    }
}
