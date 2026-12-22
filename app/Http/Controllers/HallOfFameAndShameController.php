<?php

namespace App\Http\Controllers;

use App\Support\History\CareerTotals;
use App\Support\Races\RaceCalendar;
use Illuminate\Contracts\View\View;

/**
 * The Hall of Fame and Shame (/hall-of-fame-and-shame): career rankings
 * over every season the site serves, from 2023, without a season of its
 * own. Fame: the most glory-side Oofies and the most glory stamps. Shame: the most OOF-side Oofies,
 * the most OOF stamps and the rarest OOF stamps (Fame has the rarest glory stamps). Then the OOFscore
 * Champions by season and the best single season.
 */
class HallOfFameAndShameController extends Controller
{
    public function __invoke(CareerTotals $totals): View
    {
        return view('history.hall-of-fame-and-shame', [
            'firstYear' => RaceCalendar::firstYear(),
            'fame' => $totals->gloryOofies(),
            'fameStamps' => $totals->gloryStamps(),
            'shameOofies' => $totals->oofOofies(),
            'shameStamps' => $totals->oofStamps(),
            'fameRarest' => $totals->rarestGloryStamps(),
            'rarest' => $totals->rarestOofStamps(),
            'rareAtMost' => CareerTotals::RARE_AT_MOST,
            'champions' => $totals->champions(),
            'bestSeasons' => $totals->bestSeasons(),
        ]);
    }
}
