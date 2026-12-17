<?php

namespace App\Enums;

/**
 * Where an imported driver we did not know stands: waiting for a person,
 * linked to a driver we already had, or confirmed as a new driver.
 */
enum DriverMatchStatus: string
{
    case NeedsMatching = 'needs_matching';
    case Linked = 'linked';
    case ConfirmedNew = 'confirmed_new';

    public function label(): string
    {
        return match ($this) {
            self::NeedsMatching => 'Needs matching',
            self::Linked => 'Linked',
            self::ConfirmedNew => 'Confirmed new',
        };
    }
}
