<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;
use Tests\TestCase;

class TapeComponentTest extends TestCase
{
    public function test_the_tape_is_one_decorative_strip_of_the_given_size(): void
    {
        $html = Blade::render('<x-tape size="small" />');

        $this->assertStringContainsString('class="tape tape--small"', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertSame(1, substr_count($html, 'data-tape'));
    }

    public function test_the_tape_is_medium_by_default_and_keeps_extra_classes(): void
    {
        $html = Blade::render('<x-tape class="extra" />');

        $this->assertStringContainsString('class="tape tape--medium extra"', $html);
    }

    public function test_an_unknown_size_is_refused(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('Unknown tape size [huge]');

        Blade::render('<x-tape size="huge" />');
    }
}
