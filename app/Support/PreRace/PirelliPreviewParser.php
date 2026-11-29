<?php

namespace App\Support\PreRace;

/**
 * Reads the dry compounds from the text of the FIA's Pirelli preview. Its
 * compound table has a row per compound: the C-number, then the tyre codes
 * for the four corners, whose last letter is the sidewall colour, W(hite)
 * for hard, Y(ellow) for medium and R(ed) for soft:
 *
 *     Compound   FL    FR    RL    RR
 *     C3         C1W   C2W   C3W   C4W
 *     C4         D1Y   D2Y   D3Y   D4Y
 *     C5         E1R   E2R   E3R   E4R
 */
class PirelliPreviewParser
{
    private const Colours = ['W' => 'hard', 'Y' => 'medium', 'R' => 'soft'];

    /**
     * @return array{hard: int, medium: int, soft: int}|null Null when the table is not found or incomplete
     */
    public function parse(string $text): ?array
    {
        preg_match_all('/^\s*C([1-6])\s+[A-Z]\d([WYR])\s+[A-Z]\d\2\s/m', $text, $rows, PREG_SET_ORDER);
        $compounds = [];

        foreach ($rows as [, $number, $colour]) {
            $compounds[self::Colours[$colour]] ??= (int) $number;
        }

        if (count($compounds) !== 3) {
            return null;
        }

        return ['hard' => $compounds['hard'], 'medium' => $compounds['medium'], 'soft' => $compounds['soft']];
    }
}
