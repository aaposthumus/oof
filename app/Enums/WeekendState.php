<?php

namespace App\Enums;

/**
 * Where a race weekend stands: before its first session, from its first
 * session until the race has ended, and after.
 */
enum WeekendState: string
{
    case Upcoming = 'upcoming';
    case Underway = 'underway';
    case Finished = 'finished';
}
