<?php

namespace Database\Factories;

use App\Enums\ClassicStatus;
use App\Models\ClassicRace;
use App\Models\Round;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassicRace>
 */
class ClassicRaceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'round_id' => Round::factory(),
            'score' => fake()->randomFloat(2, 0, 100),
            'candidate_score' => fake()->randomFloat(2, 0, 100),
            'award_score' => fake()->randomFloat(2, 0, 100),
            'candidate_count' => fake()->numberBetween(0, 5),
            'bronze_awards' => fake()->numberBetween(0, 20),
            'silver_awards' => fake()->numberBetween(0, 5),
            'gold_awards' => fake()->numberBetween(0, 3),
            'platinum_awards' => fake()->numberBetween(0, 1),
            'untiered_awards' => 0,
            'scored_at' => now(),
        ];
    }

    public function picked(): static
    {
        return $this->state(fn () => ['status' => ClassicStatus::Picked, 'picked_at' => now(), 'picked_by' => User::factory()]);
    }

    public function used(): static
    {
        return $this->picked()->state(fn () => ['status' => ClassicStatus::Used, 'used_on' => now()->toDateString()]);
    }
}
