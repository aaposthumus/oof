<?php

namespace Tests\Unit\PreRace;

use App\Support\PreRace\PirelliPreviewParser;
use PHPUnit\Framework\TestCase;

class PirelliPreviewParserTest extends TestCase
{
    private function fixture(string $name): string
    {
        return file_get_contents(__DIR__."/../../Fixtures/fia/{$name}.txt");
    }

    public function test_reads_the_compound_table_by_sidewall_colour(): void
    {
        $this->assertSame(['hard' => 3, 'medium' => 4, 'soft' => 5], (new PirelliPreviewParser)->parse($this->fixture('pirelli_preview_2026_las_vegas')));
    }

    public function test_ignores_the_mandatory_tyre_column_and_the_tyre_codes_that_look_like_compounds(): void
    {
        $this->assertSame(['hard' => 1, 'medium' => 2, 'soft' => 3], (new PirelliPreviewParser)->parse($this->fixture('pirelli_preview_2026_qatar')));
    }

    public function test_an_incomplete_table_reads_as_nothing(): void
    {
        $text = "Compound FL FR RL RR\nC3 C1W C2W C3W C4W\nC4 D1Y D2Y D3Y D4Y\n";

        $this->assertNull((new PirelliPreviewParser)->parse($text));
        $this->assertNull((new PirelliPreviewParser)->parse('Race Director\'s notes, no compounds here. C1 C2 C3.'));
    }
}
