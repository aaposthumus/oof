<?php

namespace Database\Factories;

use App\Models\DashboardTaskDismissal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DashboardTaskDismissal>
 */
class DashboardTaskDismissalFactory extends Factory
{
    /**
     * Define the model's default state: dismissed for good.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_type' => 'tyre_nominations',
            'subject_key' => 'round:'.fake()->unique()->numberBetween(1, 100000),
            'snoozed_until' => null,
            'reason' => fake()->sentence(),
            'user_id' => User::factory(),
        ];
    }

    public function snoozedUntil(string $date): static
    {
        return $this->state(fn () => ['snoozed_until' => $date]);
    }
}
