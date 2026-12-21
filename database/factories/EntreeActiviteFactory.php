<?php

namespace Database\Factories;

use App\Models\EntreeActivite;
use App\Models\FicheActivites;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EntreeActivite>
 */
class EntreeActiviteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fiche_activites_id' => FicheActivites::factory(),
            'ordre' => 1,
            'nom' => fake()->words(3, asText: true),
            'prix_initial' => null,
            'prix_final' => null,
        ];
    }
}
