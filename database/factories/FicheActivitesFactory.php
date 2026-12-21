<?php

namespace Database\Factories;

use App\Models\FicheActivites;
use App\Models\Groupe;
use App\Models\Voyage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FicheActivites>
 */
class FicheActivitesFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'groupe_id' => function (): string {
                $voyage = Voyage::create(['nom' => 'Thaïlande – Vietnam', 'destination' => 'Thaïlande, Vietnam', 'duree_jours' => 8, 'statut' => 'actif']);

                return Groupe::create([
                    'voyage_id' => $voyage->id,
                    'nom' => 'Groupe Thaïlande – Vietnam',
                    'reference' => fake()->unique()->bothify('TH-VN-#####'),
                    'date_depart' => '2027-08-21',
                    'date_retour' => '2027-08-28',
                ])->id;
            },
            'pays' => 'Thaïlande',
            'categorie' => 'visite',
            'nombre_personnes' => 32,
            'devise' => 'THB',
        ];
    }
}
