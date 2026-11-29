<?php

namespace Database\Factories;

use App\Models\RaceSession;
use App\Models\StartingGridSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StartingGridSlot>
 */
class StartingGridSlotFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'race_session_id' => RaceSession::factory(),
            'driver_number' => fake()->numberBetween(1, 99),
            'position' => fake()->numberBetween(1, 22),
            'lap_duration_millis' => fake()->numberBetween(65_000, 110_000),
        ];
    }
}
