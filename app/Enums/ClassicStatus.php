<?php

namespace App\Enums;

/**
 * Where a race stands in the OOF Classics series: picked for a coming post,
 * or used in one. A race without a status is still available.
 */
enum ClassicStatus: string
{
    case Picked = 'picked';
    case Used = 'used';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
