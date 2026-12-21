<?php

namespace Database\Seeders;

use App\Models\Groupe;
use App\Models\Transport;
use App\Models\TransportDevis;
use App\Models\TransportEtape;
use App\Models\TransportJour;
use App\Models\TransportZone;
use Illuminate\Database\Seeder;

class TransportModuleSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $groupe = Groupe::query()->firstWhere('reference', 'MYS-001');
        if ($groupe === null || $groupe->transports()->exists()) {
            return;
        }

        foreach (['Malaisie' => ['MYR', '8500.0000', 'Kuala Lumpur'], 'Singapour' => ['SGD', '1800.0000', 'Singapour']] as $pays => [$devise, $prix, $ville]) {
            $transport = Transport::factory()->for($groupe)->create([
                'devise' => $devise, 'date_debut' => $groupe->date_depart, 'date_fin' => $groupe->date_retour,
            ]);
            TransportZone::factory()->for($transport)->create(['pays' => $pays, 'ville' => $ville]);
            $jour = TransportJour::factory()->for($transport)->create(['date' => $groupe->date_depart, 'titre' => $ville]);
            TransportEtape::factory()->for($jour, 'jour')->create(['nom_lieu' => $ville]);
            TransportDevis::factory()->for($transport)->create([
                'devise' => $devise, 'prix_forfait' => $prix, 'statut' => 'soumis', 'soumis_le' => now(),
            ]);
        }
    }
}
