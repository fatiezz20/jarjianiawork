<?php

namespace Database\Factories;

use App\Models\Intervenant;
use App\Models\Voyage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Intervenant>
 */
class IntervenantFactory extends Factory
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
                $voyage = Voyage::create(['nom' => 'Malaisie – Singapour', 'destination' => 'Malaisie et Singapour', 'duree_jours' => 7, 'statut' => 'actif']);

                return $voyage->groupes()->create([
                    'nom' => 'Groupe Malaisie – Singapour',
                    'reference' => fake()->unique()->bothify('GUIDE-#####'),
                    'date_depart' => '2027-08-21',
                    'date_retour' => '2027-08-27',
                ])->id;
            },
            'type' => 'guide',
            'origine' => 'independant',
            'nom' => fake()->name(),
            'langue' => 'Français',
            'pays' => 'Malaisie',
            'ville' => 'Kuala Lumpur',
            'date_debut' => '2027-08-21',
            'date_fin' => '2027-08-23',
            'mode_tarification' => 'journalier',
            'nombre_jours' => 3,
        ];
    }
}
