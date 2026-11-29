<?php

namespace Database\Factories;

use App\Models\PirelliPressRelease;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PirelliPressRelease>
 */
class PirelliPressReleaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'url' => 'https://press.pirelli.com/'.fake()->unique()->slug().'/',
            'title' => fake()->sentence(),
            'published_at' => now()->subDay(),
            'checked_at' => now(),
            'suggestions_found' => 0,
        ];
    }
}
