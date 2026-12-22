<?php

namespace App\Http\Controllers;

use App\Support\History\SeasonHistory;
use App\Support\Races\RaceCalendar;
use App\Support\Races\StampLocks;
use Illuminate\Contracts\View\View;

/**
 * The History page (/history): every season the site serves on one page,
 * the current one first, with its OOFscore Champion, its Creature of
 * Habit and Morning Person, and links to its pages.
 */
class HistoryController extends Controller
{
    public function __invoke(StampLocks $locks): View
    {
        return view('history.index', [
            'firstYear' => RaceCalendar::firstYear(),
            'seasons' => SeasonHistory::rows($locks),
        ]);
    }
}
