<?php

namespace Database\Seeders;

use App\Models\EntreeActivite;
use App\Models\FicheActivites;
use Illuminate\Database\Seeder;

class ActivitesModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        FicheActivites::factory()->has(
            EntreeActivite::factory()->count(2)->sequence(
                ['ordre' => 1, 'nom' => 'Grand Palace', 'prix_initial' => '500.00'],
                ['ordre' => 2, 'nom' => 'Safari World', 'prix_initial' => '900.00', 'prix_final' => '850.00'],
            ),
            'entrees',
        )->create();
    }
}
