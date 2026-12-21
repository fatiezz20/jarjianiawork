<?php

namespace Database\Factories;

use App\Models\Groupe;
use App\Models\Transport;
use App\Models\Transporteur;
use App\Models\Voyage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Transport> */
class TransportFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'groupe_id' => function (): string {
                $voyage = Voyage::create(['nom' => fake()->city(), 'destination' => fake()->country(), 'duree_jours' => 3, 'statut' => 'actif']);

                return Groupe::create(['voyage_id' => $voyage->id, 'nom' => 'Groupe test', 'reference' => fake()->unique()->bothify('TR-#######'), 'date_depart' => '2027-08-21', 'date_retour' => '2027-08-23'])->id;
            },
            'transporteur_id' => Transporteur::factory(),
            'mode_tarification_prevu' => 'forfait',
            'type_vehicule' => 'van',
            'date_debut' => '2027-08-21',
            'date_fin' => '2027-08-23',
            'devise' => 'MYR',
            'statut' => 'en_attente',
        ];
    }
}
