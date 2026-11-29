<?php

namespace Database\Factories;

use App\Enums\TyreNominationSource;
use App\Models\Round;
use App\Models\TyreNomination;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TyreNomination>
 */
class TyreNominationFactory extends Factory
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
            'hard' => $hard,
            'medium' => $hard + 1,
            'soft' => $hard + 2,
            'source_type' => TyreNominationSource::Dataset,
            'source_url' => 'https://press.pirelli.com/'.fake()->slug(),
        ];
    }

    public function manual(): static
    {
        return $this->state(['source_type' => TyreNominationSource::Manual, 'source_url' => null]);
    }

    public function fromFia(): static
    {
        return $this->state(['source_type' => TyreNominationSource::Fia, 'source_url' => 'https://www.fia.com/system/files/decision-document/'.fake()->slug().'.pdf']);
    }
}
