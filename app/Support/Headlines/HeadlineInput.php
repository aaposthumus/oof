<?php

namespace App\Support\Headlines;

use App\Enums\HeadlineKind;
use App\Models\Round;

/**
 * What a headline may be written from: the facts sent to Claude, and what
 * in them the check accepts: the names (driver nicknames, teams, the
 * Safety Car), the stamps by id, the places and the numbers. The
 * fingerprint changes when the round's awards or standings do (outcome
 * only), which is when a generated outcome is written again.
 */
final class HeadlineInput
{
    /**
     * @param  array<string, mixed>  $facts
     * @param  list<string>  $names
     * @param  array<int, string>  $stamps  Achievement id => name
     * @param  list<string>  $places
     */
    public function __construct(
        public readonly HeadlineKind $kind,
        public readonly Round $round,
        public readonly array $facts,
        public readonly array $names,
        public readonly array $stamps,
        public readonly array $places,
        public readonly ?string $fingerprint = null,
    ) {}

    /**
     * Every number in the facts, also those inside strings ("4–6 December 2026").
     *
     * @return list<int>
     */
    public function numbers(): array
    {
        $numbers = [];
        $facts = $this->facts;

        array_walk_recursive($facts, function (mixed $value) use (&$numbers): void {
            if (is_int($value)) {
                $numbers[] = $value;
            } elseif (is_string($value) && preg_match_all('/\d+/', $value, $matches) > 0) {
                array_push($numbers, ...array_map('intval', $matches[0]));
            }
        });

        return array_values(array_unique($numbers));
    }

    /**
     * Every word in the facts' text, lower case: what a capitalised word in
     * the headline must come from.
     *
     * @return array<string, true>
     */
    public function words(): array
    {
        $words = [];
        $facts = $this->facts;

        array_walk_recursive($facts, function (mixed $value, mixed $key) use (&$words): void {
            foreach ([$value, $key] as $text) {
                if (is_string($text)) {
                    foreach (HeadlineMentions::words(str_replace(['’', '‘'], "'", $text)) as $word) {
                        $words[mb_strtolower($word)] = true;
                    }
                }
            }
        });

        return $words;
    }
}
