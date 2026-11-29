<?php

namespace Database\Factories;

use App\Enums\TyreSuggestionStatus;
use App\Models\PirelliPressRelease;
use App\Models\Round;
use App\Models\TyreNominationSuggestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TyreNominationSuggestion>
 */
class TyreNominationSuggestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hard = fake()->numberBetween(1, 3);

        return [
            'round_id' => Round::factory(),
            'pirelli_press_release_id' => PirelliPressRelease::factory(),
            'hard' => $hard,
            'medium' => $hard + 1,
            'soft' => $hard + 2,
            'status' => TyreSuggestionStatus::Pending,
        ];
    }
}
