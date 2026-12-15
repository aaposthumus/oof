<?php

namespace Database\Factories;

use App\Models\Character;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Character>
 */
class CharacterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(2),
            'name' => ucwords(fake()->words(2, true)),
            'role' => 'Extended cast',
            'kind' => Character::KIND_SUPPORTING,
            'image' => null,
            'sort' => fake()->numberBetween(10, 99),
            'bio' => null,
            'bio_approved' => false,
            'first_appeared_at' => null,
        ];
    }

    public function presenter(): static
    {
        return $this->state(fn () => ['kind' => Character::KIND_PRESENTER, 'role' => 'Presenter']);
    }

    public function appeared(?string $at = '2026-01-01 12:00:00'): static
    {
        return $this->state(fn () => ['first_appeared_at' => $at]);
    }
}
