<?php

namespace Database\Factories;

use App\Enums\HeadlineKind;
use App\Enums\HeadlineStatus;
use App\Models\RaceHeadline;
use App\Models\Round;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RaceHeadline>
 */
class RaceHeadlineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'round_id' => Round::factory(),
            'kind' => HeadlineKind::Outcome,
            'status' => HeadlineStatus::Published,
            'generated_headline' => 'Tape holds, glue sets',
            'generated_intro' => 'A tidy weekend of stamps.',
            'facts' => [],
            'model' => 'claude-sonnet-5-5',
            'attempts' => 1,
            'generated_at' => now(),
            'published_at' => now(),
        ];
    }

    public function preview(): static
    {
        return $this->state(['kind' => HeadlineKind::Preview]);
    }
}
