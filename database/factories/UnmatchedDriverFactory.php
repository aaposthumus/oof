<?php

namespace Database\Factories;

use App\Enums\DriverMatchStatus;
use App\Models\UnmatchedDriver;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnmatchedDriver>
 */
class UnmatchedDriverFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $familyName = fake()->lastName();

        return [
            'jolpica_driver_id' => fake()->unique()->slug(2),
            'given_name' => fake()->firstName(),
            'family_name' => $familyName,
            'code' => strtoupper(substr($familyName, 0, 3)),
            'permanent_number' => null,
            'date_of_birth' => fake()->dateTimeBetween('-30 years', '-18 years')->format('Y-m-d'),
            'nationality' => 'British',
            'wikipedia_url' => null,
            'seasons' => [2027],
            'status' => DriverMatchStatus::NeedsMatching,
        ];
    }
}
